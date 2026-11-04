<?php
namespace App\Services;
use App\Models\{AccountingJournal,AccountingJournalLine,AccountingPeriod,Account,GlEntry,FinancialYear,AccountingPreference};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class JournalPostingService {
    public function assertPeriod(int $company,int $periodId,string $date):AccountingPeriod {
        $p=AccountingPeriod::whereKey($periodId)->lockForUpdate()->firstOrFail();
        $year=FinancialYear::whereKey($p->financial_year_id)->firstOrFail();
        if($year->company_financial_profile_id!==$company || $p->status!=='open' || $year->status!=='open' || $date < $p->start_date->format('Y-m-d') || $date > $p->end_date->format('Y-m-d'))
            throw ValidationException::withMessages(['accounting_period_id'=>'Posting requires an open period in the same company containing the journal date.']);
        return $p;
    }
    public function assertBalanced(AccountingJournal $journal):void {
        $lines=$journal->lines()->get();if($lines->count()<2) throw ValidationException::withMessages(['lines'=>'At least two journal lines are required.']);
        $debit=0;$credit=0;
        foreach($lines as $line){$d=AccountingMoney::cents($line->debit);$c=AccountingMoney::cents($line->credit);
            if(($d<=0 && $c<=0)||($d>0 && $c>0)) throw ValidationException::withMessages(['lines'=>'Exactly one positive debit or credit per line.']);
            $account=Account::whereKey($line->account_id)->firstOrFail();
            if($account->company_financial_profile_id!==$journal->company_financial_profile_id||!$account->is_active||!$account->allow_posting) throw ValidationException::withMessages(['lines'=>'All lines must use active posting accounts in the journal company.']);
            $debit+=$d;$credit+=$c;
        }
        if($debit!==$credit)throw ValidationException::withMessages(['lines'=>'Debits and credits must balance exactly.']);
    }
    public function post(int $id,?int $actor):AccountingJournal {
        return DB::transaction(function()use($id,$actor){
            $j=AccountingJournal::whereKey($id)->lockForUpdate()->firstOrFail();
            if(!in_array($j->status,['approved','draft'],true)) throw ValidationException::withMessages(['status'=>'Journal is not eligible for posting.']);
            $preference=AccountingPreference::where('company_financial_profile_id',$j->company_financial_profile_id)->first();
            if(($preference?->require_journal_approval??true)&&$j->status!=='approved')throw ValidationException::withMessages(['status'=>'Journal approval required.']);
            $this->assertPeriod($j->company_financial_profile_id,$j->accounting_period_id,$j->journal_date->format('Y-m-d'));
            $this->assertBalanced($j);
            foreach($j->lines as $line)GlEntry::create(['accounting_journal_id'=>$j->id,'accounting_journal_line_id'=>$line->id,'account_id'=>$line->account_id,'company_financial_profile_id'=>$j->company_financial_profile_id,'entry_date'=>$j->journal_date->format('Y-m-d'),'debit'=>$line->debit,'credit'=>$line->credit]);
            $j->update(['status'=>'posted','posted_by'=>$actor,'posted_at'=>now()]);
            AccountingAudit::record('journal',$j->id,'posted',$actor);
            return $j->fresh('lines');
        });
    }
}
