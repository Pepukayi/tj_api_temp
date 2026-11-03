<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditLimitHistory extends Model
{
    protected $table =
        'tj_api.credit_limit_history';

    protected $fillable = [
        'credit_account_id',
        'old_limit',
        'new_limit',
        'credit_application_id',
        'changed_by',
        'reason',
        'effective_from',
    ];

    protected $casts = [
        'old_limit' => 'decimal:2',
        'new_limit' => 'decimal:2',
        'effective_from' => 'datetime',
    ];
}