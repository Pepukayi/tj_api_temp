<?php
namespace App\Services;
use Illuminate\Validation\ValidationException;
final class AccountingMoney {
    public static function cents(string|int|float $amount):int {
        $s=(string)$amount;
        if(!preg_match('/^-?\d+(?:\.\d{1,2})?$/D',$s)) throw ValidationException::withMessages(['amount'=>'Amount must have at most two decimal places.']);
        $negative=str_starts_with($s,'-'); $s=ltrim($s,'-'); [$whole,$fraction]=array_pad(explode('.',$s,2),2,'');
        if(strlen($whole)>14) throw ValidationException::withMessages(['amount'=>'Amount is too large.']);
        $n=((int)$whole*100)+(int)str_pad($fraction,2,'0');return $negative?-$n:$n;
    }
    public static function format(int $cents):string {return ($cents<0?'-':'').intdiv(abs($cents),100).'.'.str_pad((string)(abs($cents)%100),2,'0',STR_PAD_LEFT);}
}
