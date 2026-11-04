<?php
namespace App\Http\Controllers\Api;
use App\Models\{InventoryGlMapping,InventoryAccountingPosting,InventoryVariance,Account,AccountingJournal,FactInventoryMovement};
use App\Services\{AccountingMoney,JournalPostingService,AccountingAudit};
use Illuminate\Http\{Request,JsonResponse};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule,ValidationException};
class InventoryAccountingController extends AccountingFoundationController {
    private const POSTING_TYPES=['receipts','issues','cost-of-sales','adjustments','transfers'];
    public function mappings(Request $r):JsonResponse {$this->permission($r,'accounting.inventory.view');return response()->json(InventoryGlMapping::when($r->filled('company_financial_profile_id'),fn($q)=>$q->where('company_financial_profile_id',$r->integer('company_financial_profile_id')))->paginate(50));}
    private function mappingData(Request $r,bool $updating=false):array {
        return $r->validate(['company_financial_profile_id'=>$updating?'prohibited':'required|integer|exists:company_financial_profiles,id','movement_type'=>$updating?'prohibited':['required',Rule::in(self::POSTING_TYPES)],'debit_account_id'=>'required|integer|exists:accounts,id','credit_account_id'=>'required|integer|exists:accounts,id']);
    }
    private function validateAccounts(int $company,array $d):void {
        if($d['debit_account_id']===$d['credit_account_id'])throw ValidationException::withMessages(['credit_account_id'=>'Debit and credit accounts must differ.']);
        foreach(['debit_account_id','credit_account_id'] as $key)if(!Account::whereKey($d[$key])->where('company_financial_profile_id',$company)->where('is_active',true)->where('allow_posting',true)->exists())throw ValidationException::withMessages([$key=>'Account must be active, postable and in the correct company.']);
    }
    public function createMapping(Request $r):JsonResponse {$this->permission($r,'accounting.inventory.manage');$d=$this->mappingData($r);$this->validateAccounts((int)$d['company_financial_profile_id'],$d);return response()->json(InventoryGlMapping::create($d),201);}
    public function updateMapping(Request $r,InventoryGlMapping $inventoryGlMapping):JsonResponse {$this->permission($r,'accounting.inventory.manage');$d=$this->mappingData($r,true);$this->validateAccounts($inventoryGlMapping->company_financial_profile_id,$d);$inventoryGlMapping->update($d);return response()->json($inventoryGlMapping->fresh());}
    public function valuation(Request $r):JsonResponse {
        $this->permission($r,'accounting.inventory.view');$r->validate(['warehouse_id'=>'sometimes|integer','product_id'=>'sometimes|integer']);
        $q=FactInventoryMovement::query()->when($r->filled('warehouse_id'),fn($q)=>$q->where('warehouse_id',$r->integer('warehouse_id')))->when($r->filled('product_id'),fn($q)=>$q->where('product_id',$r->integer('product_id')));
        $rows=$q->selectRaw('product_id, warehouse_id, SUM(COALESCE(quantity_in,0)-COALESCE(quantity_out,0)) as quantity, SUM((COALESCE(quantity_in,0)-COALESCE(quantity_out,0))*COALESCE(unit_cost,0)) as historical_cost_amount')->groupBy('product_id','warehouse_id')->paginate(100);
        return response()->json(['method'=>'movement_historical_cost_not_FIFO_or_weighted_average','data'=>$rows]);
    }
    public function productValuation(Request $r,int $productId):JsonResponse {$r->merge(['product_id'=>$productId]);return $this->valuation($r);}
    public function postReceipt(Request $r,int $id):JsonResponse {return $this->postSource($r,'receipts',$id);}
    public function postIssue(Request $r,int $id):JsonResponse {return $this->postSource($r,'issues',$id);}
    public function postCostOfSales(Request $r,int $id):JsonResponse {return $this->postSource($r,'cost-of-sales',$id);}
    public function postAdjustment(Request $r,int $id):JsonResponse {return $this->postSource($r,'adjustments',$id);}
    public function postTransfer(Request $r,int $id):JsonResponse {return $this->postSource($r,'transfers',$id);}
    private function postSource(Request $r,string $type,int $id):JsonResponse {
        $this->permission($r,'accounting.inventory.post');$d=$r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id','accounting_period_id'=>'required|integer|exists:accounting_periods,id']);
        return DB::transaction(function()use($r,$d,$type,$id){
            $company=(int)$d['company_financial_profile_id'];$movement=FactInventoryMovement::whereKey($id)->lockForUpdate()->firstOrFail();
            if(InventoryAccountingPosting::where('company_financial_profile_id',$company)->where('source_id',$id)->exists())throw ValidationException::withMessages(['source_id'=>'Movement already posted for this operation.']);
            $mapping=InventoryGlMapping::where('company_financial_profile_id',$company)->where('movement_type',$type)->first();
            if(!$mapping)throw ValidationException::withMessages(['movement_type'=>'Configure inventory GL mapping first.']);
            $this->validateAccounts($company,['debit_account_id'=>$mapping->debit_account_id,'credit_account_id'=>$mapping->credit_account_id]);
            if(!$movement->movement_date||$movement->unit_cost===null)throw ValidationException::withMessages(['source_id'=>'Movement requires a date and unit cost.']);
            $qtyIn=(float)($movement->quantity_in??0);$qtyOut=(float)($movement->quantity_out??0);
            if($qtyIn>0 && $qtyOut>0)throw ValidationException::withMessages(['source_id'=>'Movement cannot have both inward and outward quantities.']);
            if(in_array($type,['receipts'],true)&&$qtyIn<=0)throw ValidationException::withMessages(['source_id'=>'Receipt requires inbound stock.']);
            if(in_array($type,['issues','cost-of-sales'],true)&&$qtyOut<=0)throw ValidationException::withMessages(['source_id'=>'Issue requires outbound stock.']);
            if(($qtyIn+$qtyOut)<=0)throw ValidationException::withMessages(['source_id'=>'Movement must have positive quantity.']);
            // Historical movement cost is used; require pricing approval for accounting materiality.
            $amount=round(($qtyIn+$qtyOut)*(float)$movement->unit_cost,2);if($amount<=0)throw ValidationException::withMessages(['unit_cost'=>'Positive movement cost is required.']);
            $amountString=number_format($amount,2,'.','');
            $date=(string)$movement->movement_date;
            app(JournalPostingService::class)->assertPeriod($company,(int)$d['accounting_period_id'],substr($date,0,10));
            $journal=AccountingJournal::create(['company_financial_profile_id'=>$company,'accounting_period_id'=>$d['accounting_period_id'],'journal_date'=>substr($date,0,10),'reference'=>'INV-'.strtoupper(str_replace('-','_',$type)).'-'.$id,'description'=>'Inventory '.$type.' movement '.$id,'status'=>'approved','approved_by'=>$r->user()->id,'created_by'=>$r->user()->id,'source_type'=>'inventory:'.$type,'source_id'=>$id]);
            $journal->lines()->create(['account_id'=>$mapping->debit_account_id,'debit'=>$amountString,'credit'=>'0.00']);
            $journal->lines()->create(['account_id'=>$mapping->credit_account_id,'debit'=>'0.00','credit'=>$amountString]);
            $posted=app(JournalPostingService::class)->post($journal->id,$r->user()->id);
            InventoryAccountingPosting::create(['company_financial_profile_id'=>$company,'posting_type'=>$type,'source_id'=>$id,'accounting_journal_id'=>$posted->id]);
            return response()->json(['posting'=>$posted,'movement_id'=>$id],201);
        });
    }
    public function transactions(Request $r):JsonResponse {$this->permission($r,'accounting.inventory.view');return response()->json(InventoryAccountingPosting::orderByDesc('id')->paginate(50));}
    public function variances(Request $r):JsonResponse {$this->permission($r,'accounting.inventory.view');return response()->json(InventoryVariance::when($r->filled('company_financial_profile_id'),fn($q)=>$q->where('company_financial_profile_id',$r->integer('company_financial_profile_id')))->paginate(50));}
    public function resolveVariance(Request $r,InventoryVariance $variance):JsonResponse {$this->permission($r,'accounting.inventory.manage');$d=$r->validate(['resolution'=>'required|string|max:500']);return DB::transaction(function()use($r,$variance,$d){$v=InventoryVariance::whereKey($variance->id)->lockForUpdate()->firstOrFail();if($v->status!=='open')throw ValidationException::withMessages(['status'=>'Variance already resolved.']);$v->update(['status'=>'resolved','resolution'=>$d['resolution'],'resolved_by'=>$r->user()->id,'resolved_at'=>now()]);AccountingAudit::record('inventory_variance',$v->id,'resolved',$r->user()->id);return response()->json($v->fresh());});}
    public function valuationReport(Request $r):JsonResponse {return $this->valuation($r);}
    public function accountingReport(Request $r):JsonResponse {return $this->transactions($r);}
}
