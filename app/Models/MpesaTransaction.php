<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\MultiTenant; // <-- Import the trait

class MpesaTransaction extends Model
{
    use HasFactory, MultiTenant; // <-- Apply trait here

    protected $fillable = [
        'transaction_type',
        'trans_id',
        'trans_time',
        'trans_amount',
        'business_short_code',
        'bill_ref_number',
        'invoice_number',
        'org_account_balance',
        'third_party_trans_id',
        'msisdn',
        'first_name',
        'middle_name',
        'tenant_id',
        'last_name',
        'processing_status',
        'processing_error',
        'verification_conversation_id',
        'verification_originator_id',
        'verified_at',
        'matched_loan_id',
        'applied_amount',
        'unapplied_amount',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'trans_amount' => 'decimal:2',
        'applied_amount' => 'decimal:2',
        'unapplied_amount' => 'decimal:2',
    ];

    public function loanPayments()
    {
        return $this->hasMany(LoanPayment::class, 'mpesa_transaction_id');
    }

    public function bankTransaction()
    {
        return $this->hasOne(BankTransaction::class, 'mpesa_transaction_id');
    }
}
