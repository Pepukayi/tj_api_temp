<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AccountingJournal extends Model {
    protected $table = 'accounting_journals';
    protected $fillable = ['company_financial_profile_id', 'accounting_period_id', 'reference', 'journal_date', 'description', 'status', 'source_type', 'source_id', 'created_by', 'approved_by', 'posted_by', 'posted_at', 'reversal_of_id'];
    protected $casts = ['journal_date'=>'date:Y-m-d', 'posted_at'=>'datetime'];
    public function lines() { return $this->hasMany(AccountingJournalLine::class, 'accounting_journal_id'); }
    public function entries() { return $this->hasMany(GlEntry::class, 'accounting_journal_id'); }
}
