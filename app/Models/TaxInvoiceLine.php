<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TaxInvoiceLine extends Model {
    protected $table = 'tax_invoice_lines';
    protected $fillable = ['tax_invoice_id', 'description', 'quantity', 'unit_price', 'line_subtotal', 'vat_amount', 'line_total'];
    protected $casts = ['quantity'=>'decimal:4', 'unit_price'=>'decimal:2', 'line_subtotal'=>'decimal:2', 'vat_amount'=>'decimal:2', 'line_total'=>'decimal:2'];

}
