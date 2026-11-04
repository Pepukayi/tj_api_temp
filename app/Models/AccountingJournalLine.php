<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AccountingJournalLine extends Model {
    protected $table = 'accounting_journal_lines';
    protected $fillable = ['accounting_journal_id', 'account_id', 'description', 'debit', 'credit'];
    protected $casts = ['debit'=>'decimal:2', 'credit'=>'decimal:2'];

}
