<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingPeriod extends Model
{
    protected $table = 'accounting_periods';
    protected $fillable = ['financial_year_id', 'name', 'period_number', 'start_date', 'end_date', 'status', 'opened_at', 'closed_at', 'opened_by', 'closed_by'];
    protected $casts = ['period_number' => 'integer', 'start_date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d', 'opened_at' => 'datetime', 'closed_at' => 'datetime'];
}
