<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TaxAdjustmentNote extends Model {
    protected $table = 'tax_adjustment_notes';
    protected $fillable = ['tax_invoice_id', 'type', 'reason', 'amount', 'status'];
    protected $casts = ['amount'=>'decimal:2'];

}
