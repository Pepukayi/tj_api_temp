<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingCurrency extends Model
{
    protected $table = 'accounting_currencies';
    protected $fillable = ['code', 'name', 'symbol', 'decimal_places', 'is_active'];
    protected $casts = ['decimal_places' => 'integer', 'is_active' => 'boolean'];
}
