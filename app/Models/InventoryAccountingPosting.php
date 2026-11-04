<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InventoryAccountingPosting extends Model {
    protected $table = 'inventory_accounting_postings';
    protected $fillable = ['company_financial_profile_id', 'posting_type', 'source_id', 'accounting_journal_id'];
    protected $casts = [];

}
