<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TaxInvoice extends Model {
    protected $table = 'tax_invoices';
    protected $fillable = ['company_financial_profile_id', 'sales_header_id', 'invoice_number', 'invoice_date', 'customer_name', 'customer_tax_number', 'customer_address', 'subtotal', 'vat_amount', 'total', 'status', 'issued_at', 'issued_by'];
    protected $casts = ['invoice_date'=>'date:Y-m-d', 'subtotal'=>'decimal:2', 'vat_amount'=>'decimal:2', 'total'=>'decimal:2', 'issued_at'=>'datetime'];
    public function lines() { return $this->hasMany(TaxInvoiceLine::class, 'tax_invoice_id'); }
}
