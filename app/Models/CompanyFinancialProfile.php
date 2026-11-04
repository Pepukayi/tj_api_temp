<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyFinancialProfile extends Model
{
    protected $table = 'company_financial_profiles';
    protected $fillable = ['company_code', 'company_name', 'registration_number', 'tax_number', 'base_currency_code', 'financial_year_start_month', 'is_active'];
    protected $casts = ['financial_year_start_month' => 'integer', 'is_active' => 'boolean'];
}
