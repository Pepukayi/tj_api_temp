<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingPreference extends Model
{
    protected $table = 'accounting_preferences';
    protected $fillable = ['company_financial_profile_id', 'allow_backdated_entries', 'require_journal_approval', 'auto_post_inventory', 'date_format'];
    protected $casts = ['allow_backdated_entries' => 'boolean', 'require_journal_approval' => 'boolean', 'auto_post_inventory' => 'boolean'];
}
