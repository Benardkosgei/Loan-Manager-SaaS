<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class MpesaLoanRepayment extends Model
{
    use MultiTenant;

    protected $table = 'loan_repayments';

    protected $fillable = [
        'loan_id',
        'repayment_date',
        'penalty',
        'principal_amount',
        'interest',
        'fee',
        'balance',
        'status',
    ];

    protected $appends = ['raw_repayment_date'];

    public function loan()
    {
        return $this->belongsTo('App\Models\MpesaLoan', 'loan_id')->withDefault();
    }

    public function getRepaymentDateAttribute($value)
    {
        $date_format = get_date_format();
        return \Carbon\Carbon::parse($value)->format("$date_format");
    }

    protected function rawRepaymentDate(): Attribute
    {
        return new Attribute(
            get: fn() => $this->getRawOriginal('repayment_date'),
        );
    }
}
