<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobCard extends Model
{
    public const OPEN = 'Open';

    public const IN_PROGRESS = 'In progress';

    public const AWAITING_PARTS = 'Awaiting parts';

    public const COMPLETED = 'Completed';

    public const INVOICED = 'Invoiced';

    protected $fillable = [
        'customer_id',
        'appliance',
        'serial_number',
        'technician_id',
        'booked_date',
        'priority',
        'fault',
        'status',
        'created_by',
    ];

    protected $casts = [
        'booked_date' => 'date:Y-m-d',
    ];

    protected $appends = [
        'code',
        'customer_name',
        'technician',
        'work',
    ];

    public function getCodeAttribute(): string
    {
        return 'JC-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getCustomerNameAttribute(): ?string
    {
        return $this->customer?->customer_name;
    }

    public function getTechnicianAttribute(): ?string
    {
        return $this->technicianUser?->name;
    }

    public function getWorkAttribute(): ?string
    {
        return $this->fault;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(DimCustomer::class, 'customer_id');
    }

    public function technicianUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JobCardLine::class);
    }

    public function labour(): HasMany
    {
        return $this->hasMany(JobCardLabour::class);
    }

    public function activity(): HasMany
    {
        return $this->hasMany(JobCardEvent::class)->orderBy('id');
    }
};
