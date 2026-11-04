<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AccountNumbering extends Model {
    protected $table = 'account_numbering';
    protected $fillable = ['company_financial_profile_id', 'prefix', 'number_length', 'next_number'];
    protected $casts = [];

}
