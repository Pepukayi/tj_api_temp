<?php
namespace App\Http\Controllers\Api;
use App\Models\{TaxInvoice,TaxInvoiceLine,TaxInvoiceNumbering,TaxAdjustmentNote,CompanyFinancialProfile,FactSalesHeader};
use App\Services\{AccountingMoney,AccountingAudit};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\{Request,JsonResponse};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule,ValidationException};
class TaxInvoiceController extends AccountingFoundationController {
    public function numbering(Request $r):JsonResponse {$this->permission($r,'accounting.tax.view');$d=$r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id']);return response()->json(TaxInvoiceNumbering::firstOrCreate(['company_financial_profile_id'=>$d['company_financial_profile_id']]));}
    public function updateNumbering(Request $r):JsonResponse {
        $this->permission($r,'accounting.tax.manage');$d=$r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id','prefix'=>'sometimes|string|max:20','pad_length'=>'sometimes|integer|between:1,15','next_number'=>'sometimes|integer|min:1']);$id=$d['company_financial_profile_id'];unset($d['company_financial_profile_id']);return response()->json(DB::transaction(function()use($id,$d){$n=TaxInvoiceNumbering::firstOrCreate(['company_financial_profile_id'=>$id]);$n=TaxInvoiceNumbering::whereKey($n->id)->lockForUpdate()->firstOrFail();if(TaxInvoice::where('company_financial_profile_id',$id)->whereNotNull('invoice_number')->exists() && (array_key_exists('next_number',$d)||array_key_exists('prefix',$d)))throw ValidationException::withMessages(['next_number'=>'Cannot change sequence or prefix after invoices have been issued.']);$n->update($d);return $n->fresh();}));
    }
    public function index(Request $r):JsonResponse {$this->permission($r,'accounting.tax.view');return response()->json(TaxInvoice::when($r->filled('company_financial_profile_id'),fn($q)=>$q->where('company_financial_profile_id',$r->integer('company_financial_profile_id')))->orderByDesc('id')->paginate(50));}
    public function show(Request $r,TaxInvoice $taxInvoice):JsonResponse {$this->permission($r,'accounting.tax.view');return response()->json($taxInvoice->load('lines'));}
    public function create(Request $r):JsonResponse {
        $this->permission($r,'accounting.tax.manage');$d=$r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id','sales_header_id'=>'sometimes|nullable|integer|exists:fact_sales_header,id','invoice_date'=>'required|date_format:Y-m-d','customer_name'=>'required|string|max:200','customer_tax_number'=>'sometimes|nullable|string|max:100','customer_address'=>'sometimes|nullable|string|max:3000','lines'=>'required|array|min:1','lines.*.description'=>'required|string|max:255','lines.*.quantity'=>'required|numeric|gt:0|decimal:0,4','lines.*.unit_price'=>'required|numeric|min:0|decimal:0,2','lines.*.vat_amount'=>'required|numeric|min:0|decimal:0,2']);
        return DB::transaction(function()use($d,$r){
            $lines=$d['lines'];unset($d['lines']);$sub=0;$vat=0;$prepared=[];
            foreach($lines as $line){$qty=(string)$line['quantity'];$price=AccountingMoney::cents($line['unit_price']);
                // Money arithmetic at four-decimal quantity; no floating point currency totals.
                [$w,$f]=array_pad(explode('.',$qty,2),2,'');$units=(int)$w*10000+(int)str_pad($f,4,'0');$lineCents=intdiv($price*$units+5000,10000);$tax=AccountingMoney::cents($line['vat_amount']);$sub+=$lineCents;$vat+=$tax;
                $prepared[]=['description'=>$line['description'],'quantity'=>$qty,'unit_price'=>AccountingMoney::format($price),'line_subtotal'=>AccountingMoney::format($lineCents),'vat_amount'=>AccountingMoney::format($tax),'line_total'=>AccountingMoney::format($lineCents+$tax)];
            }
            $d['subtotal']=AccountingMoney::format($sub);$d['vat_amount']=AccountingMoney::format($vat);$d['total']=AccountingMoney::format($sub+$vat);
            $invoice=TaxInvoice::create($d);foreach($prepared as $item)$invoice->lines()->create($item);
            AccountingAudit::record('tax_invoice',$invoice->id,'created',$r->user()->id);return response()->json($invoice->load('lines'),201);
        });
    }
    private function assertValid(TaxInvoice $invoice):void {
        if($invoice->lines()->count()===0)throw ValidationException::withMessages(['lines'=>'Invoice requires at least one line.']);
        if(!$invoice->customer_name || AccountingMoney::cents($invoice->total)<=0)throw ValidationException::withMessages(['total'=>'Invoice must have a customer and positive amount.']);
        $s=0;$v=0;foreach($invoice->lines as $line){$s+=AccountingMoney::cents($line->line_subtotal);$v+=AccountingMoney::cents($line->vat_amount);}
        if($s!==AccountingMoney::cents($invoice->subtotal)||$v!==AccountingMoney::cents($invoice->vat_amount)||$s+$v!==AccountingMoney::cents($invoice->total))throw ValidationException::withMessages(['total'=>'Invoice totals do not reconcile.']);
    }
    public function validateInvoice(Request $r,TaxInvoice $taxInvoice):JsonResponse {$this->permission($r,'accounting.tax.view');$this->assertValid($taxInvoice);return response()->json(['valid'=>true,'invoice_id'=>$taxInvoice->id]);}
    public function issue(Request $r,TaxInvoice $taxInvoice):JsonResponse {
        $this->permission($r,'accounting.tax.issue');return DB::transaction(function()use($taxInvoice,$r){
            $invoice=TaxInvoice::whereKey($taxInvoice->id)->lockForUpdate()->firstOrFail();if($invoice->status!=='draft')throw ValidationException::withMessages(['status'=>'Only draft invoices can be issued.']);$this->assertValid($invoice);
            $n=TaxInvoiceNumbering::firstOrCreate(['company_financial_profile_id'=>$invoice->company_financial_profile_id]);$n=TaxInvoiceNumbering::whereKey($n->id)->lockForUpdate()->firstOrFail();
            $number=$n->prefix.str_pad((string)$n->next_number,$n->pad_length,'0',STR_PAD_LEFT);$n->increment('next_number');$invoice->update(['status'=>'issued','invoice_number'=>$number,'issued_by'=>$r->user()->id,'issued_at'=>now()]);AccountingAudit::record('tax_invoice',$invoice->id,'issued',$r->user()->id,['invoice_number'=>$number]);return response()->json($invoice->fresh('lines'));
        });
    }
    public function pdf(Request $r,TaxInvoice $taxInvoice) {
        $this->permission($r,'accounting.tax.view');if($taxInvoice->status!=='issued')throw ValidationException::withMessages(['status'=>'PDF only available for issued invoices.']);
        $profile=CompanyFinancialProfile::findOrFail($taxInvoice->company_financial_profile_id);
        return Pdf::loadView('pdf.tax-invoice',['invoice'=>$taxInvoice->load('lines'),'profile'=>$profile])->download('tax-invoice-'.$taxInvoice->invoice_number.'.pdf');
    }
    public function credits(Request $r):JsonResponse {return $this->notes($r,'credit');}
    public function debits(Request $r):JsonResponse {return $this->notes($r,'debit');}
    private function notes(Request $r,string $type):JsonResponse {$this->permission($r,'accounting.tax.view');return response()->json(TaxAdjustmentNote::where('type',$type)->orderByDesc('id')->paginate(50));}
    public function createCredit(Request $r):JsonResponse {return $this->createNote($r,'credit');}
    public function createDebit(Request $r):JsonResponse {return $this->createNote($r,'debit');}
    private function createNote(Request $r,string $type):JsonResponse {
        $this->permission($r,'accounting.tax.manage');$d=$r->validate(['tax_invoice_id'=>'required|integer|exists:tax_invoices,id','reason'=>'required|string|max:500','amount'=>'required|numeric|gt:0|decimal:0,2']);
        $invoice=TaxInvoice::findOrFail($d['tax_invoice_id']);if($invoice->status!=='issued')throw ValidationException::withMessages(['tax_invoice_id'=>'Adjustment requires an issued invoice.']);
        if($type==='credit' && AccountingMoney::cents($d['amount'])>AccountingMoney::cents($invoice->total))throw ValidationException::withMessages(['amount'=>'Credit exceeds invoice total.']);
        $d['type']=$type;$d['status']='draft';$note=TaxAdjustmentNote::create($d);AccountingAudit::record('tax_note',$note->id,'created',$r->user()->id);return response()->json($note,201);
    }
    public function showCredit(Request $r,TaxAdjustmentNote $creditNote):JsonResponse {$this->permission($r,'accounting.tax.view');abort_unless($creditNote->type==='credit',404);return response()->json($creditNote);}
    public function showDebit(Request $r,TaxAdjustmentNote $debitNote):JsonResponse {$this->permission($r,'accounting.tax.view');abort_unless($debitNote->type==='debit',404);return response()->json($debitNote);}
    public function audit(Request $r,TaxInvoice $taxInvoice):JsonResponse {$this->permission($r,'accounting.tax.view');return response()->json(\App\Models\AccountingAuditEvent::where('subject_type','tax_invoice')->where('subject_id',$taxInvoice->id)->orderBy('id')->get());}
}
