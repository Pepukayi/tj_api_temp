<?php
namespace App\Http\Controllers\Api;
use App\Models\{Account,AccountGroup,AccountType,AccountNumbering,AccountMapping};
use Illuminate\Http\{Request,JsonResponse};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule,ValidationException};
class ChartOfAccountsController extends AccountingFoundationController {
    private function checkCompanyAccount(int $company, int $account):void {
        abort_unless(Account::whereKey($account)->where('company_financial_profile_id',$company)->exists(),422,'Account belongs to another company.');
    }
    public function index(Request $r):JsonResponse { $this->permission($r,'accounting.coa.view');return response()->json(Account::when($r->filled('company_financial_profile_id'),fn($q)=>$q->where('company_financial_profile_id',$r->integer('company_financial_profile_id')))->orderBy('number')->paginate(50)); }
    public function show(Request $r,Account $account):JsonResponse {$this->permission($r,'accounting.coa.view');return response()->json($account);}
    public function store(Request $r):JsonResponse {$this->permission($r,'accounting.coa.manage');$d=$this->validatedAccount($r);$this->verifyRelations($d);return response()->json(Account::create($d),201);}
    public function update(Request $r,Account $account):JsonResponse {
        $this->permission($r,'accounting.coa.manage');$d=$this->validatedAccount($r,$account);
        if($account->is_active===false && ($d['is_active']??false)===true) throw ValidationException::withMessages(['is_active'=>'Use the activate endpoint.']);
        $d['company_financial_profile_id']=$account->company_financial_profile_id; $this->verifyRelations($d,$account->id);
        if(isset($d['account_type_id']) && $d['account_type_id']!=$account->account_type_id && \App\Models\GlEntry::where('account_id',$account->id)->exists()) throw ValidationException::withMessages(['account_type_id'=>'Cannot change type of an account with postings.']);
        $account->update($d);return response()->json($account->fresh());
    }
    private function validatedAccount(Request $r,?Account $a=null):array {
        $req=$a?'sometimes|required':'required';
        return $r->validate([
            'company_financial_profile_id'=>$a?'prohibited':['required','integer',Rule::exists('company_financial_profiles','id')],
            'account_type_id'=>[$req,'integer',Rule::exists('account_types','id')],
            'account_group_id'=>['sometimes','nullable','integer',Rule::exists('account_groups','id')],
            'parent_id'=>['sometimes','nullable','integer',Rule::exists('accounts','id')],
            'number'=>[$req,'string','max:40',Rule::unique('accounts','number')->where('company_financial_profile_id',$a?->company_financial_profile_id??$r->input('company_financial_profile_id'))->ignore($a?->id)],
            'name'=>[$req,'string','max:160'],'is_active'=>'sometimes|boolean','allow_posting'=>'sometimes|boolean'
        ]);
    }
    private function verifyRelations(array $d,?int $accountId=null):void {
        $company=(int)$d['company_financial_profile_id'];
        if(!empty($d['account_group_id']) && !AccountGroup::whereKey($d['account_group_id'])->where('company_financial_profile_id',$company)->exists()) throw ValidationException::withMessages(['account_group_id'=>'Group belongs to another company.']);
        if(!empty($d['parent_id'])) { $this->checkCompanyAccount($company,(int)$d['parent_id']);if($accountId && ($accountId===$d['parent_id'] || $this->isDescendant($accountId,(int)$d['parent_id']))) throw ValidationException::withMessages(['parent_id'=>'Account hierarchy cycle.']); }
    }
    private function isDescendant(int $id,int $parent):bool {for($i=0;$i<100 && $parent;$i++){if($parent===$id)return true;$parent=(int)Account::whereKey($parent)->value('parent_id');}return $parent!==0;}
    public function setActive(Request $r,Account $account,string $flag):JsonResponse {
        $this->permission($r,'accounting.coa.manage');$active=$flag==='activate';
        if(!$active && \App\Models\GlEntry::where('account_id',$account->id)->exists()) { /* Historical entries remain; no deletion. */ }
        $account->update(['is_active'=>$active]);return response()->json($account->fresh());
    }
    public function activate(Request $r,Account $account):JsonResponse {return $this->setActive($r,$account,'activate');}
    public function deactivate(Request $r,Account $account):JsonResponse {return $this->setActive($r,$account,'deactivate');}
    public function hierarchy(Request $r):JsonResponse {$this->permission($r,'accounting.coa.view');$d=$r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id']);return response()->json(Account::where('company_financial_profile_id',$d['company_financial_profile_id'])->orderBy('number')->get()->groupBy(fn($a)=>$a->parent_id??'root'));}
    public function types(Request $r):JsonResponse {$this->permission($r,'accounting.coa.view');return response()->json(AccountType::orderBy('code')->get());}
    public function createType(Request $r):JsonResponse {$this->permission($r,'accounting.coa.manage');$d=$r->validate(['code'=>'required|string|max:20|unique:account_types,code','name'=>'required|string|max:100','normal_balance'=>['required',Rule::in(['debit','credit'])]]);return response()->json(AccountType::create($d),201);}
    public function groups(Request $r):JsonResponse {$this->permission($r,'accounting.coa.view');return response()->json(AccountGroup::when($r->filled('company_financial_profile_id'),fn($q)=>$q->where('company_financial_profile_id',$r->integer('company_financial_profile_id')))->paginate(50));}
    public function createGroup(Request $r):JsonResponse {$this->permission($r,'accounting.coa.manage');$d=$r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id','code'=>['required','string','max:30',Rule::unique('account_groups','code')->where('company_financial_profile_id',$r->input('company_financial_profile_id'))],'name'=>'required|string|max:120','parent_id'=>'sometimes|nullable|integer|exists:account_groups,id']);if(!empty($d['parent_id']) && !AccountGroup::whereKey($d['parent_id'])->where('company_financial_profile_id',$d['company_financial_profile_id'])->exists())throw ValidationException::withMessages(['parent_id'=>'Cross-company group.']);return response()->json(AccountGroup::create($d),201);}
    public function numbering(Request $r):JsonResponse {$this->permission($r,'accounting.coa.view');$d=$r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id']);return response()->json(AccountNumbering::firstOrCreate(['company_financial_profile_id'=>$d['company_financial_profile_id']]));}
    public function updateNumbering(Request $r):JsonResponse {$this->permission($r,'accounting.coa.manage');$d=$r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id','prefix'=>'sometimes|string|max:15','number_length'=>'sometimes|integer|between:1,20','next_number'=>'sometimes|integer|min:1']);$id=$d['company_financial_profile_id'];unset($d['company_financial_profile_id']);return response()->json(DB::transaction(function()use($id,$d){$n=AccountNumbering::firstOrCreate(['company_financial_profile_id'=>$id]);$n=AccountNumbering::whereKey($n->id)->lockForUpdate()->firstOrFail();$n->update($d);return $n->fresh();}));}
    public function mappings(Request $r):JsonResponse {$this->permission($r,'accounting.coa.view');return response()->json(AccountMapping::when($r->filled('company_financial_profile_id'),fn($q)=>$q->where('company_financial_profile_id',$r->integer('company_financial_profile_id')))->paginate(50));}
    public function createMapping(Request $r):JsonResponse {$this->permission($r,'accounting.coa.manage');$d=$this->mappingRules($r);$this->checkCompanyAccount((int)$d['company_financial_profile_id'],(int)$d['account_id']);return response()->json(AccountMapping::create($d),201);}
    public function updateMapping(Request $r,AccountMapping $accountMapping):JsonResponse {$this->permission($r,'accounting.coa.manage');$d=$r->validate(['account_id'=>'required|integer|exists:accounts,id']);$this->checkCompanyAccount($accountMapping->company_financial_profile_id,(int)$d['account_id']);$accountMapping->update($d);return response()->json($accountMapping->fresh());}
    private function mappingRules(Request $r):array {return $r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id','mapping_key'=>['required','string','max:80',Rule::unique('account_mappings','mapping_key')->where('company_financial_profile_id',$r->input('company_financial_profile_id'))],'account_id'=>'required|integer|exists:accounts,id']);}
}
