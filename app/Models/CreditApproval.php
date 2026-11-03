<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditApproval extends Model
{
    protected $table =
        'tj_api.credit_approval';

    protected $fillable = [
        'credit_application_id',
        'approval_level',
        'approver_id',
        'decision',
        'comments',
        'decision_at',
    ];

    protected $casts = [
        'decision_at' => 'datetime',
    ];

    public function application()
    {
        return $this->belongsTo(
            CreditApplication::class,
            'credit_application_id'
        );
    }

    public function approver()
    {
        return $this->belongsTo(
            User::class,
            'approver_id'
        );
    }
}