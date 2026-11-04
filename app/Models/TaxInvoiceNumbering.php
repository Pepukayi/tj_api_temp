<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TaxInvoiceNumbering extends Model {
    protected $table = 'tax_invoice_numbering';
    protected $fillable = ['company_financial_profile_id', 'prefix', 'next_number', 'pad_length'];
    protected $casts = [];

}
