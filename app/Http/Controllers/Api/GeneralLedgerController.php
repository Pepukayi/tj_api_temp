<?php
namespace App\Http\Controllers\Api;
use App\Models\{AccountingJournal,AccountingJournalLine,AccountingPeriod,Account,GlEntry,AccountingAuditEvent};
use App\Services\{JournalPostingService,AccountingAudit,AccountingMoney};
use Illuminate\Http\{Request,JsonResponse};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule,ValidationException};
class GeneralLedgerController extends AccountingFoundationController {
    public function journals(Request $r):JsonResponse {$this->permission($r,'accounting.gl.view');return response()->json(AccountingJournal::with('lines')->when($r->filled('company_financial_profile_id'),fn($q)=>$q->where('company_financial_profile_id',$r->integer('company_financial_profile_id')))->orderByDesc('id')->paginate(30));}
    public function show(Request $r,AccountingJournal $journal):JsonResponse {$this->permission($r,'accounting.gl.view');return response()->json($journal->load('lines'));}
    private function rules(Request $r,bool $update=false):array {
        $req=$update?'sometimes|required':'required';
        return $r->validate(['company_financial_profile_id'=>$update?'prohibited':'required|integer|exists:company_financial_profiles,id','accounting_period_id'=>[$req,'integer',Rule::exists('accounting_periods','id')],'reference'=>[$req,'string','max:80'],'journal_date'=>[$req,'date_format:Y-m-d'],'description'=>'sometimes|nullable|string|max:500','lines'=>[$req,'array','min:2'],'lines.*.account_id'=>'required_with:lines|integer|exists:accounts,id','lines.*.description'=>'nullable|string|max:500','lines.*.debit'=>'required_with:lines|numeric|min:0|decimal:0,2','lines.*.credit'=>'required_with:lines|numeric|min:0|decimal:0,2']);
    }
    public function create(Request $r):JsonResponse {
        $this->permission($r,'accounting.gl.manage');$d=$this->rules($r);return DB::transaction(function()use($d,$r){
            $lines=$d['lines'];unset($d['lines']);$d['created_by']=$r->user()->id;$j=AccountingJournal::create($d);$this->replaceLines($j,$lines);AccountingAudit::record('journal',$j->id,'created',$r->user()->id);return response()->json($j->load('lines'),201);
        });
    }
    private function replaceLines(AccountingJournal $j,array $lines):void {
        $j->lines()->delete();foreach($lines as $line) $j->lines()->create(['account_id'=>$line['account_id'],'description'=>$line['description']??null,'debit'=>$line['debit'],'credit'=>$line['credit']]);
        app(JournalPostingService::class)->assertBalanced($j->fresh());
    }
    public function update(Request $r,AccountingJournal $journal):JsonResponse {
        $this->permission($r,'accounting.gl.manage');$d=$this->rules($r,true);return DB::transaction(function()use($journal,$d,$r){
            $j=AccountingJournal::whereKey($journal->id)->lockForUpdate()->firstOrFail();if($j->status!=='draft')throw ValidationException::withMessages(['status'=>'Only drafts can be edited.']);
            $lines=$d['lines']??null;unset($d['lines']);$j->update($d);if($lines!==null)$this->replaceLines($j,$lines);
            app(JournalPostingService::class)->assertBalanced($j->fresh());AccountingAudit::record('journal',$j->id,'updated',$r->user()->id);return response()->json($j->fresh('lines'));
        });
    }
    public function delete(Request $r,AccountingJournal $journal):JsonResponse {
        $this->permission($r,'accounting.gl.manage');return DB::transaction(function()use($journal,$r){$j=AccountingJournal::whereKey($journal->id)->lockForUpdate()->firstOrFail();if($j->status!=='draft')throw ValidationException::withMessages(['status'=>'Only drafts can be deleted.']);AccountingAudit::record('journal',$j->id,'deleted',$r->user()->id);$j->delete();return response()->json(['deleted'=>true]);});
    }
    private function changeStatus(Request $r,AccountingJournal $journal,string $from,string $to,string $permission):JsonResponse {
        $this->permission($r,$permission);return DB::transaction(function()use($journal,$from,$to,$r){$j=AccountingJournal::whereKey($journal->id)->lockForUpdate()->firstOrFail();if($j->status!==$from)throw ValidationException::withMessages(['status'=>"Only {$from} journals may be {$to}."]);if($to==='approved'){$this->ensureNotSelfApproved($j,$r);app(JournalPostingService::class)->assertBalanced($j);$j->approved_by=$r->user()->id;}$j->status=$to;$j->save();AccountingAudit::record('journal',$j->id,$to,$r->user()->id);return response()->json($j->fresh('lines'));});
    }
    private function ensureNotSelfApproved(AccountingJournal $j,Request $r):void {if($j->created_by===$r->user()->id)throw ValidationException::withMessages(['approval'=>'Creator cannot approve their own journal.']);}
    public function submit(Request $r,AccountingJournal $journal):JsonResponse {return $this->changeStatus($r,$journal,'draft','submitted','accounting.gl.manage');}
    public function approve(Request $r,AccountingJournal $journal):JsonResponse {return $this->changeStatus($r,$journal,'submitted','approved','accounting.gl.approve');}
    public function reject(Request $r,AccountingJournal $journal):JsonResponse {return $this->changeStatus($r,$journal,'submitted','rejected','accounting.gl.approve');}
    public function post(Request $r,AccountingJournal $journal):JsonResponse {$this->permission($r,'accounting.gl.post');return response()->json(app(JournalPostingService::class)->post($journal->id,$r->user()->id));}
    public function reverse(Request $r,AccountingJournal $journal):JsonResponse {
        $this->permission($r,'accounting.gl.post');$d=$r->validate(['accounting_period_id'=>'required|integer|exists:accounting_periods,id','journal_date'=>'required|date_format:Y-m-d']);
        return DB::transaction(function()use($journal,$d,$r){
            $original=AccountingJournal::whereKey($journal->id)->lockForUpdate()->firstOrFail();if($original->status!=='posted'||AccountingJournal::where('reversal_of_id',$original->id)->exists())throw ValidationException::withMessages(['status'=>'Journal not reversible or already reversed.']);
            app(JournalPostingService::class)->assertPeriod($original->company_financial_profile_id,$d['accounting_period_id'],$d['journal_date']);
            $rev=AccountingJournal::create(['company_financial_profile_id'=>$original->company_financial_profile_id,'accounting_period_id'=>$d['accounting_period_id'],'journal_date'=>$d['journal_date'],'reference'=>'REV-'.$original->id.'-'.strtoupper(\Illuminate\Support\Str::random(8)),'description'=>'Reversal of '.$original->reference,'status'=>'approved','approved_by'=>$r->user()->id,'created_by'=>$r->user()->id,'reversal_of_id'=>$original->id]);
            foreach($original->lines as $line)$rev->lines()->create(['account_id'=>$line->account_id,'description'=>'Reversal: '.$line->description,'debit'=>$line->credit,'credit'=>$line->debit]);
            $posted=app(JournalPostingService::class)->post($rev->id,$r->user()->id);AccountingAudit::record('journal',$original->id,'reversed',$r->user()->id,['reversal_id'=>$rev->id]);return response()->json($posted,201);
        });
    }
    public function lines(Request $r):JsonResponse {$this->permission($r,'accounting.gl.view');$d=$r->validate(['accounting_journal_id'=>'required|integer|exists:accounting_journals,id']);return response()->json(AccountingJournalLine::where('accounting_journal_id',$d['accounting_journal_id'])->paginate(100));}
    private function filterEntries(Request $r){$r->validate(['company_financial_profile_id'=>'required|integer|exists:company_financial_profiles,id','start_date'=>'sometimes|date_format:Y-m-d','end_date'=>'sometimes|date_format:Y-m-d']);return GlEntry::where('company_financial_profile_id',$r->integer('company_financial_profile_id'))->when($r->filled('start_date'),fn($q)=>$q->whereDate('entry_date','>=',$r->input('start_date')))->when($r->filled('end_date'),fn($q)=>$q->whereDate('entry_date','<=',$r->input('end_date')));}
    public function entries(Request $r):JsonResponse {$this->permission($r,'accounting.gl.view');return response()->json($this->filterEntries($r)->orderByDesc('id')->paginate(100));}
    public function accountBalance(Request $r,Account $account):JsonResponse {$this->permission($r,'accounting.gl.view');$q=GlEntry::where('account_id',$account->id);return response()->json(['account_id'=>$account->id,'debit'=>$q->sum('debit'),'credit'=>(clone $q)->sum('credit'),'balance'=>(clone $q)->sum('debit')-(clone $q)->sum('credit')]);}
    public function accountTransactions(Request $r,Account $account):JsonResponse {$this->permission($r,'accounting.gl.view');return response()->json(GlEntry::where('account_id',$account->id)->orderByDesc('entry_date')->paginate(100));}
    public function trialBalance(Request $r):JsonResponse {$this->permission($r,'accounting.gl.view');$rows=$this->filterEntries($r)->selectRaw('account_id, SUM(debit) AS debit, SUM(credit) AS credit')->groupBy('account_id')->orderBy('account_id')->get();return response()->json(['accounts'=>$rows,'total_debits'=>$rows->sum('debit'),'total_credits'=>$rows->sum('credit')]);}
    public function generalLedgerReport(Request $r):JsonResponse {return $this->entries($r);}
    public function journalReport(Request $r):JsonResponse {return $this->journals($r);}
    public function audit(Request $r):JsonResponse {$this->permission($r,'accounting.gl.view');return response()->json(AccountingAuditEvent::orderByDesc('id')->paginate(100));}
}
