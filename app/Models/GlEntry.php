<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GlEntry extends Model {
    protected $table = 'gl_entries';
    protected $fillable = ['accounting_journal_id', 'accounting_journal_line_id', 'account_id', 'company_financial_profile_id', 'entry_date', 'debit', 'credit'];
    protected $casts = ['entry_date'=>'date:Y-m-d', 'debit'=>'decimal:2', 'credit'=>'decimal:2'];

}
