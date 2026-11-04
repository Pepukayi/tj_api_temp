<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AccountingAuditEvent extends Model {
    protected $table = 'accounting_audit_events';
    protected $fillable = ['subject_type', 'subject_id', 'action', 'actor_id', 'details'];
    protected $casts = ['details'=>'array', 'created_at'=>'datetime'];
    public $timestamps = false;
}
