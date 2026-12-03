<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\LoanPayment;
use App\Models\MpesaLoan;
use App\Models\MpesaLoanRepayment;
use App\Models\MpesaMember;
use App\Models\MpesaTransaction;
use App\Models\TenantSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MpesaPaymentProcessor
{
    public function processVerifiedReceipt(MpesaTransaction $receipt): void
    {
        DB::transaction(function () use ($receipt) {
            $receipt = MpesaTransaction::withoutGlobalScopes()
                ->whereKey($receipt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($receipt->processing_status === 'processed') {
                return;
            }

            $receipt->verified_at = $receipt->verified_at ?? now();

            $bankAccountId = TenantSetting::withoutGlobalScopes()
                ->where('tenant_id', $receipt->tenant_id)
                ->where('name', 'mpesa_clearing_bank_account_id')
                ->value('value');

            $bankAccount = $bankAccountId
                ? BankAccount::withoutGlobalScopes()
                    ->with('currency')
                    ->where('tenant_id', $receipt->tenant_id)
                    ->find($bankAccountId)
                : null;

            if (! $bankAccount || $bankAccount->currency->name !== 'KES') {
                $this->markForReview($receipt, 'A KES M-PESA clearing bank account is not configured.');
                return;
            }

            $transDate = $this->transactionDate($receipt->trans_time);
            if ($transDate < $bankAccount->getRawOriginal('opening_date')) {
                $this->markForReview($receipt, 'The receipt predates the configured clearing account.');
                return;
            }

            $creatorId = User::withoutGlobalScopes()
                ->where('tenant_id', $receipt->tenant_id)
                ->where('user_type', 'admin')
                ->orderBy('id')
                ->value('id');

            if (! $creatorId) {
                $this->markForReview($receipt, 'No tenant administrator is available to own the clearing entry.');
                return;
            }

            $bankTransaction = BankTransaction::withoutGlobalScopes()
                ->where('mpesa_transaction_id', $receipt->id)
                ->first();

            if (! $bankTransaction) {
                $bankTransaction = new BankTransaction();
                $bankTransaction->trans_date = $transDate;
                $bankTransaction->bank_account_id = $bankAccount->id;
                $bankTransaction->amount = $receipt->trans_amount;
                $bankTransaction->dr_cr = 'cr';
                $bankTransaction->type = 'deposit';
                $bankTransaction->status = 1;
                $bankTransaction->description = 'M-PESA receipt ' . $receipt->trans_id;
                $bankTransaction->created_user_id = $creatorId;
                $bankTransaction->tenant_id = $receipt->tenant_id;
                $bankTransaction->mpesa_transaction_id = $receipt->id;
                $bankTransaction->save();
            }

            $members = MpesaMember::withoutGlobalScopes()
                ->where('tenant_id', $receipt->tenant_id)
                ->where('national_id', $receipt->bill_ref_number)
                ->where('status', 1)
                ->limit(2)
                ->get();

            if ($members->count() !== 1) {
                $this->markForReview(
                    $receipt,
                    $members->isEmpty()
                        ? 'No active member matches the BillRefNumber.'
                        : 'BillRefNumber matches more than one active member.'
                );
                return;
            }

            $loans = MpesaLoan::withoutGlobalScopes()
                ->where('tenant_id', $receipt->tenant_id)
                ->where('borrower_id', $members->first()->id)
                ->where('status', 1)
                ->limit(2)
                ->lockForUpdate()
                ->get();

            if ($loans->count() !== 1) {
                $this->markForReview(
                    $receipt,
                    $loans->isEmpty()
                        ? 'The member has no active loan.'
                        : 'The member has multiple active loans; automatic allocation was skipped.'
                );
                return;
            }

            $loan = $loans->first();
            $receipt->matched_loan_id = $loan->id;
            $this->applyReceiptAmount($receipt, $loan);
        });
    }

    private function applyReceiptAmount(MpesaTransaction $receipt, MpesaLoan $loan): void
    {
        $remainingAmount = $this->toMinorUnits($receipt->unapplied_amount);
        if ($remainingAmount <= 0) {
            $receipt->processing_status = 'processed';
            $receipt->processing_error = null;
            $receipt->save();
            return;
        }

        $paymentDate = Carbon::createFromFormat('YmdHis', $receipt->trans_time)->startOfDay();
        $repayments = MpesaLoanRepayment::withoutGlobalScopes()
            ->where('tenant_id', $receipt->tenant_id)
            ->where('loan_id', $loan->id)
            ->where('status', 0)
            ->orderBy('repayment_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $appliedAmount = 0;
        $principalPaid = 0;

        foreach ($repayments as $repayment) {
            if ($remainingAmount <= 0) {
                break;
            }

            $repaymentDate = Carbon::parse($repayment->getRawOriginal('repayment_date'))->startOfDay();
            $daysLate = $paymentDate->greaterThan($repaymentDate)
                ? (int) $repaymentDate->diffInDays($paymentDate)
                : 0;
            $previousPenalties = $this->toMinorUnits(LoanPayment::withoutGlobalScopes()
                ->where('tenant_id', $receipt->tenant_id)
                ->where('repayment_id', $repayment->id)
                ->sum('late_penalties'));
            $penaltyDue = max(
                0,
                ($daysLate * $this->toMinorUnits($repayment->penalty)) - $previousPenalties
            );

            $paidPenalty = min($remainingAmount, $penaltyDue);
            $remainingAmount -= $paidPenalty;

            $paidInterest = min($remainingAmount, $this->toMinorUnits($repayment->interest));
            $remainingAmount -= $paidInterest;

            $paidPrincipal = min($remainingAmount, $this->toMinorUnits($repayment->principal_amount));
            $remainingAmount -= $paidPrincipal;

            $paymentAmount = $paidPrincipal + $paidInterest + $paidPenalty;
            if ($paymentAmount <= 0) {
                continue;
            }

            $loanPayment = new LoanPayment();
            $loanPayment->loan_id = $loan->id;
            $loanPayment->paid_at = $paymentDate->toDateString();
            $loanPayment->late_penalties = $this->majorUnits($paidPenalty);
            $loanPayment->interest = $this->majorUnits($paidInterest);
            $loanPayment->repayment_amount = $this->majorUnits($paidPrincipal + $paidInterest);
            $loanPayment->total_amount = $this->majorUnits($paymentAmount);
            $loanPayment->remarks = 'M-PESA receipt ' . $receipt->trans_id;
            $loanPayment->repayment_id = $repayment->id;
            $loanPayment->member_id = $loan->borrower_id;
            $loanPayment->mpesa_transaction_id = $receipt->id;
            $loanPayment->tenant_id = $receipt->tenant_id;
            $loanPayment->save();

            $principalRemaining = max(0, $this->toMinorUnits($repayment->principal_amount) - $paidPrincipal);
            $interestRemaining = max(0, $this->toMinorUnits($repayment->interest) - $paidInterest);
            $repayment->principal_amount = $this->majorUnits($principalRemaining);
            $repayment->interest = $this->majorUnits($interestRemaining);
            $repayment->amount_to_pay = $this->majorUnits($principalRemaining + $interestRemaining);
            $repayment->balance = $this->majorUnits(
                max(0, $this->toMinorUnits($repayment->balance) - $paidPrincipal)
            );
            $repayment->status = ($repayment->amount_to_pay <= 0 && $paidPenalty >= $penaltyDue) ? 1 : 0;
            $repayment->save();

            $appliedAmount += $paymentAmount;
            $principalPaid += $paidPrincipal;
        }

        if ($appliedAmount > 0) {
            $loan->total_paid = $this->majorUnits(
                $this->toMinorUnits($loan->total_paid ?? 0) + $principalPaid
            );
            if (! MpesaLoanRepayment::withoutGlobalScopes()
                ->where('tenant_id', $receipt->tenant_id)
                ->where('loan_id', $loan->id)
                ->where('status', 0)
                ->exists()) {
                $loan->status = 2;
            }
            $loan->save();
        }

        $receipt->applied_amount = $this->majorUnits(
            $this->toMinorUnits($receipt->applied_amount) + $appliedAmount
        );
        $receipt->unapplied_amount = $this->majorUnits(
            max(0, $this->toMinorUnits($receipt->unapplied_amount) - $appliedAmount)
        );
        $receipt->processing_status = $this->toMinorUnits($receipt->unapplied_amount) > 0 ? 'needs_review' : 'processed';
        $receipt->processing_error = $this->toMinorUnits($receipt->unapplied_amount) > 0
            ? 'Some verified funds could not be allocated to scheduled repayments.'
            : null;
        $receipt->save();
    }

    private function markForReview(MpesaTransaction $receipt, string $reason): void
    {
        $receipt->processing_status = 'needs_review';
        $receipt->processing_error = $reason;
        $receipt->unapplied_amount = $this->majorUnits(max(
            $this->toMinorUnits($receipt->unapplied_amount),
            $this->toMinorUnits($receipt->trans_amount) - $this->toMinorUnits($receipt->applied_amount)
        ));
        $receipt->save();
    }

    private function transactionDate(string $transTime): string
    {
        $date = Carbon::createFromFormat('YmdHis', $transTime);
        if (! $date) {
            throw new \UnexpectedValueException('Invalid M-PESA transaction timestamp.');
        }

        return $date->toDateString();
    }

    private function toMinorUnits($amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function majorUnits(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
