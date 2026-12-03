<?php

namespace App\Models;

use App\Traits\Member;
use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;

class LoanPayment extends Model {

    use MultiTenant, Member;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'loan_payments';

    protected $fillable = [
        'loan_id',
        'paid_at',
        'late_penalties',
        'interest',
        'repayment_amount',
        'total_amount',
        'repayment_id',
        'member_id',
        'transaction_id',
        'remarks',
         'tenant_id',
        'mpesa_transaction_id',
    ];

    public function loan() {
        return $this->belongsTo('App\Models\Loan', 'loan_id')->withDefault();
    }

    public function member() {
        return $this->belongsTo('App\Models\Member', 'member_id')->withDefault();
    }

    public function transaction() {
        return $this->belongsTo('App\Models\Transaction', 'transaction_id')->withDefault();
    }

    public function mpesaTransaction() {
        return $this->belongsTo(MpesaTransaction::class, 'mpesa_transaction_id');
    }

    public function getPaidAtAttribute($value) {
        $date_format = get_date_format();
        return \Carbon\Carbon::parse($value)->format("$date_format");
    }
}