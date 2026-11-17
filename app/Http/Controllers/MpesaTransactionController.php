<?php

namespace App\Http\Controllers;

use App\Models\MpesaLoan;
use App\Models\MpesaLoanRepayment;
use App\Models\LoanPayment;
use App\Models\MpesaTransaction;
use App\Models\MpesaMember;
use App\Models\TenantSetting;
use App\Notifications\LoanPaymentNotification;
use App\Utilities\LoanCalculator as Calculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MpesaTransactionController extends Controller
{
    /**
     * Shared callback endpoint for all tenants
     */
    public function handleMpesaCallback(Request $request)
    {
        Log::info('Incoming M-PESA Callback:', $request->all());

        try {
            // ✅ Validate input data
            $validated = $request->validate([
                'BusinessShortCode' => 'required|string',
                'TransID' => 'required|string',
                'TransTime' => 'required|string|size:14', // YmdHis format
                'TransAmount' => 'required|numeric|min:0',
                'BillRefNumber' => 'required|string',
                'MSISDN' => 'required|string',
                'FirstName' => 'nullable|string|max:50',
                'MiddleName' => 'nullable|string|max:50',
                'LastName' => 'nullable|string|max:50',
                'TransactionType' => 'nullable|string',
                'InvoiceNumber' => 'nullable|string',
                'OrgAccountBalance' => 'nullable|string',
                'ThirdPartyTransID' => 'nullable|string',
            ]);

            $data = $validated;

            // ✅ Check for duplicate transaction
            $existingTransaction = MpesaTransaction::where('trans_id', $data['TransID'])->first();
            if ($existingTransaction) {
                Log::warning("Duplicate transaction received: {$data['TransID']} for tenant {$existingTransaction->tenant_id}");
                return $this->sendResponse('Transaction already processed', 0);
            }

            // ✅ Identify tenant by shortcode
            $shortcode = $data['BusinessShortCode'];
            $tenant = TenantSetting::where('name', 'tenant_shortcode')
                ->where('value', $shortcode)
                ->first();

            Log::info('Getting tenant M-PESA shortcode:' . json_encode($tenant));

            if (!$tenant) {
                Log::error("Tenant not found for shortcode: {$shortcode}");
                return $this->sendResponse('Tenant not found', 1);
            }

            // ✅ Record transaction
            $mpesaTransaction = MpesaTransaction::create([
                'transaction_type' => $data['TransactionType'] ?? 'C2B',
                'trans_id' => $data['TransID'],
                'trans_time' => $data['TransTime'],
                'trans_amount' => (float) $data['TransAmount'],
                'business_short_code' => $shortcode,
                'bill_ref_number' => $data['BillRefNumber'],
                'invoice_number' => $data['InvoiceNumber'] ?? null,
                'org_account_balance' => $data['OrgAccountBalance'] ?? null,
                'third_party_trans_id' => $data['ThirdPartyTransID'] ?? null,
                'msisdn' => $data['MSISDN'],
                'first_name' => $data['FirstName'] ?? null,
                'middle_name' => $data['MiddleName'] ?? null,
                'last_name' => $data['LastName'] ?? null,
                'tenant_id' => $tenant->tenant_id,
            ]);

            // ✅ BillRefNumber is now the member's national ID
            $nationalId = $data['BillRefNumber'];
            $member = $this->findMember($nationalId, $tenant->tenant_id);

            if (!$member) {
                Log::warning("Tenant {$tenant->tenant_id}: No member found for national_id {$nationalId}");
                return $this->sendResponse('Member not found', 1);
            }

            // ✅ Get member's first active loan
            $loan = $this->findActiveLoan($member->id, $tenant->tenant_id);

            if ($loan) {
                Log::info("Tenant {$tenant->tenant_id}: Loan found for member national_id {$nationalId}");
                $this->Record_loan_payment($loan, (float) $data['TransAmount'], $data['TransTime'], $mpesaTransaction->id);
            } else {
                Log::warning("Tenant {$tenant->tenant_id}: Member {$member->id} has no active loan");
            }

            return $this->sendResponse();

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('M-PESA callback validation failed: ' . json_encode($e->errors()));
            return $this->sendResponse('Invalid request data', 1);
        } catch (\Exception $e) {
            Log::error('M-PESA callback error: ' . $e->getMessage());
            return $this->sendResponse('Internal server error', 1);
        }
    }

    private function findLoanByLoanId($loanId, $tenantId)
    {
        $loan = MpesaLoan::where('loan_id', $loanId)
            ->where('tenant_id', $tenantId)
            ->where('status', 1)
            ->first();

        if ($loan) {
            Log::info("Tenant {$tenantId}: Loan found by loan_id {$loanId}");
        }

        return $loan;
    }

    private function findMember($nationalId, $tenantId)
    {
        $member = MpesaMember::where('national_id', $nationalId)
            ->where('tenant_id', $tenantId)
            ->first();

        if ($member) {
            Log::info("Tenant {$tenantId}: Member found by national_id {$nationalId}");
        } else {
            Log::info("Tenant {$tenantId}: No member found for national_id {$nationalId}");
        }

        return $member;
    }

    private function findActiveLoan($memberId, $tenantId)
    {
        $loan = MpesaLoan::where('borrower_id', $memberId)
            ->where('tenant_id', $tenantId)
            ->where('status', 1)
            ->orderBy('created_at', 'asc')
            ->first();

        if ($loan) {
            Log::info("Tenant {$tenantId}: Active loan found for member {$memberId}");
        }

        return $loan;
    }

    private function sendResponse($message = 'Accepted', $code = 0)
    {
        return response()->json([
            'ResultCode' => $code,
            'ResultDesc' => $message
        ]);
    }

    /**
     * Record a loan payment for the tenant (same function name preserved)
     */
    public function Record_loan_payment($loan, $amount, $transTime, $mpesaTransactionId = null)
    {
        // Validate amount
        $amount_paid = (float) $amount;
        if ($amount_paid <= 0) {
            Log::error("Invalid payment amount: {$amount_paid} for loan {$loan->id}");
            return $this->sendResponse('Invalid payment amount', 1);
        }

        return DB::transaction(function () use ($loan, $amount_paid, $transTime, $mpesaTransactionId) {
            try {
                // ✅ Lock the loan row to prevent race conditions
                $loanId = $loan->id;
                $tenantId = $loan->tenant_id;
                
                Log::info("Recording payment for Tenant {$tenantId}, Loan {$loanId}");

                $loan = MpesaLoan::where('id', $loanId)
                    ->lockForUpdate()
                    ->first();

                if (!$loan) {
                    Log::error("Loan not found: {$loanId}");
                    return $this->sendResponse('Loan not found', 1);
                }

                // Parse transaction time
                $dateTime = \DateTime::createFromFormat('YmdHis', $transTime);
                if (!$dateTime) {
                    Log::warning("Invalid TransTime format: {$transTime}, using current date");
                    $dateTime = new \DateTime();
                }
                $formattedDate = $dateTime->format('Y-m-d');

                $late_penalties = 0;
                $remaining_balance = $loan->total_payable - ($loan->total_paid ?? 0);

                // Handle overpayment
                $extra_amount = 0;
                $actual_amount_paid = $amount_paid;
                if ($amount_paid > $remaining_balance) {
                    $extra_amount = $amount_paid - $remaining_balance;
                    $actual_amount_paid = $remaining_balance;
                }

                // ✅ Lock repayments to prevent concurrent processing
                $unpaid_repayments = MpesaLoanRepayment::where('loan_id', $loan->id)
                    ->where('status', 0)
                    ->orderBy('repayment_date')
                    ->lockForUpdate()
                    ->get();

                $total_paid = 0;
                $remaining_payment = $actual_amount_paid;

                foreach ($unpaid_repayments as $repayment) {
                    if ($remaining_payment <= 0) break;

                    // Allocate payment: principal → interest → fee
                    $paid_principal = min($remaining_payment, $repayment->principal_amount);
                    $remaining_payment -= $paid_principal;

                    $paid_interest = min($remaining_payment, $repayment->interest);
                    $remaining_payment -= $paid_interest;

                    $paid_fee = min($remaining_payment, $repayment->fee);
                    $remaining_payment -= $paid_fee;

                    $total_repayment_amount = $paid_principal + $paid_interest + $paid_fee;

                    if ($total_repayment_amount > 0) {
                        // Create loan payment record
                        $loan_payment = new LoanPayment([
                            'loan_id' => $loan->id,
                            'paid_at' => $formattedDate,
                            'late_penalties' => $late_penalties,
                            'interest' => $paid_interest,
                            'fee' => $paid_fee,
                            'repayment_amount' => $total_repayment_amount,
                            'total_amount' => $total_repayment_amount + $late_penalties,
                            'repayment_id' => $repayment->id,
                            'member_id' => $loan->borrower_id,
                            'tenant_id' => $loan->tenant_id,
                            'transaction_id' => $mpesaTransactionId, // Link to M-PESA transaction
                        ]);
                        $loan_payment->save();

                        // Update repayment record
                        $repayment->principal_amount = max(0, $repayment->principal_amount - $paid_principal);
                        $repayment->interest = max(0, $repayment->interest - $paid_interest);
                        $repayment->fee = max(0, $repayment->fee - $paid_fee);
                        $repayment->amount_to_pay = max(0, $repayment->amount_to_pay - $total_repayment_amount);
                        $repayment->balance = max(0, $repayment->balance - $total_repayment_amount);

                        if ($repayment->amount_to_pay <= 0) {
                            $repayment->status = 1;
                        }

                        $repayment->save();
                        $total_paid += $total_repayment_amount;
                    }
                }

                // Update loan totals
                $loan->total_paid = ($loan->total_paid ?? 0) + $total_paid;
                if ($loan->total_paid >= $loan->total_payable) {
                    $loan->status = 2; // Fully paid
                }

                if ($extra_amount > 0) {
                    $loan->extra_amount = ($loan->extra_amount ?? 0) + $extra_amount;
                }

                $loan->save();

                // ✅ Notify borrower (uncomment when ready)
                // if ($loan->borrower_id) {
                //     $borrower = MpesaMember::find($loan->borrower_id);
                //     if ($borrower) {
                //         $borrower->notify(new LoanPaymentNotification([
                //             'loan' => $loan,
                //             'amount' => $amount_paid,
                //             'paid_at' => $formattedDate
                //         ]));
                //     }
                // }

                Log::info("Payment recorded successfully for Tenant {$loan->tenant_id}, Loan {$loan->id}. Amount: {$amount_paid}, Total Paid: {$total_paid}");

                return $this->sendResponse();

            } catch (\Exception $e) {
                Log::error("Tenant {$tenantId}: Error recording payment for loan {$loanId} — " . $e->getMessage() . "\n" . $e->getTraceAsString());
                throw $e; // Re-throw to trigger transaction rollback
            }
        });
    }

    private function getRepayments($calculator, $interest_type)
    {
        switch ($interest_type) {
            case 'flat_rate':
                return $calculator->get_flat_rate();
            case 'fixed_rate':
                return $calculator->get_fixed_rate();
            case 'mortgage':
                return $calculator->get_mortgage();
            case 'one_time':
                return $calculator->get_one_time();
            default:
                throw new \Exception('Invalid interest type');
        }
    }
}
