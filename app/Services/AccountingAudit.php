<?php
namespace App\Services;
use App\Models\AccountingAuditEvent;
final class AccountingAudit {
    public static function record(string $type, int $id, string $action, ?int $user, array $details=[]):void {
        AccountingAuditEvent::create(['subject_type'=>$type,'subject_id'=>$id,'action'=>$action,'actor_id'=>$user,'details'=>$details]);
    }
}
