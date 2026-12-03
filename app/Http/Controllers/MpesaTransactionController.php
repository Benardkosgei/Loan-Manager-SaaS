<?php

namespace App\Http\Controllers;

use App\Models\MpesaTransaction;
use App\Models\TenantSetting;
use App\Services\MpesaPaymentProcessor;
use App\Services\MpesaRegistrationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class MpesaTransactionController extends Controller
{
    public function reprocessReceipt($tenant, $id, MpesaPaymentProcessor $processor)
    {
        $receipt = MpesaTransaction::where('tenant_id', app('tenant')->id)->findOrFail($id);

        if ($receipt->processing_status !== 'needs_review' || ! $receipt->verified_at) {
            return back()->with('error', _lang('Only verified M-PESA receipts awaiting review can be reprocessed.'));
        }

        try {
            $processor->processVerifiedReceipt($receipt);
        } catch (\Throwable $e) {
            Log::error('Unable to reprocess verified M-PESA receipt', [
                'trans_id' => $receipt->trans_id,
                'exception' => $e->getMessage(),
            ]);
            return back()->with('error', _lang('M-PESA receipt could not be reprocessed. Check the application logs.'));
        }

        return back()->with('success', _lang('Verified M-PESA receipt reprocessed.'));
    }

    public function handleMpesaCallback(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'BusinessShortCode' => 'required',
            'TransID' => 'required|string|max:100',
            'TransTime' => ['required', 'regex:/^\d{14}$/'],
            'TransAmount' => 'required|numeric|min:0.01',
            'BillRefNumber' => 'required|string|max:191',
            'MSISDN' => 'required|string|max:32',
            'FirstName' => 'nullable|string|max:50',
            'MiddleName' => 'nullable|string|max:50',
            'LastName' => 'nullable|string|max:50',
            'TransactionType' => 'nullable|string|max:100',
            'InvoiceNumber' => 'nullable|string|max:100',
            'OrgAccountBalance' => 'nullable|numeric',
            'ThirdPartyTransID' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            Log::warning('M-PESA callback validation failed', [
                'errors' => $validator->errors()->keys(),
            ]);
            return $this->response('Invalid request data', 1, 422);
        }

        $data = $validator->validated();
        $shortcode = (string) $data['BusinessShortCode'];
        if (! ctype_digit($shortcode) || strlen($shortcode) > 20) {
            return $this->response('Invalid business shortcode', 1, 422);
        }

        $tenantSettings = TenantSetting::withoutGlobalScopes()
            ->where('name', 'tenant_shortcode')
            ->where('value', $shortcode)
            ->limit(2)
            ->get();

        if ($tenantSettings->count() !== 1) {
            Log::warning('M-PESA callback has no unique tenant mapping', [
                'shortcode' => $shortcode,
                'matches' => $tenantSettings->count(),
            ]);
            return $this->response('Business shortcode is not configured', 1, 422);
        }

        try {
            $receipt = $this->persistReceipt($data, $shortcode, $tenantSettings->first()->tenant_id);
        } catch (\Throwable $e) {
            Log::error('Unable to persist M-PESA receipt', [
                'trans_id' => $data['TransID'],
                'exception' => $e->getMessage(),
            ]);
            return $this->response('Receipt could not be recorded', 1, 500);
        }

        if (in_array($receipt->processing_status, ['processed', 'needs_review', 'verification_failed'], true)) {
            return $this->response('Transaction already recorded', 0);
        }

        if ($receipt->processing_status === 'verifying') {
            return $this->response();
        }

        if (
            $receipt->processing_status === 'verification_submitting'
            && $receipt->updated_at
            && $receipt->updated_at->gt(now()->subMinutes(5))
        ) {
            return $this->response();
        }

        return $this->submitVerification($receipt, $shortcode);
    }

    public function handleStatusResult(Request $request, MpesaPaymentProcessor $processor)
    {
        if (! $this->hasValidStatusToken($request)) {
            return $this->response('Unauthorized callback', 1, 403);
        }

        $result = $request->input('Result');
        if (! is_array($result)) {
            return $this->response('Invalid status result', 1, 422);
        }

        $receipt = $this->findReceiptForStatusResult($result);
        if (! $receipt) {
            Log::warning('M-PESA status result could not be matched to a receipt');
            return $this->response();
        }

        if (in_array($receipt->processing_status, ['processed', 'needs_review'], true)) {
            return $this->response();
        }

        if ((string) ($result['ResultCode'] ?? '') !== '0') {
            $this->markVerificationFailed($receipt, 'Safaricom did not confirm the transaction.');
            return $this->response();
        }

        $parameters = $this->resultParameters($result);
        $verifiedReceipt = $parameters['TransactionReceipt'] ?? $parameters['ReceiptNo'] ?? null;
        $verifiedAmount = $parameters['TransactionAmount'] ?? $parameters['Amount'] ?? null;

        if (
            ! is_string($verifiedReceipt)
            || ! hash_equals($receipt->trans_id, trim($verifiedReceipt))
            || ! is_numeric($verifiedAmount)
            || $this->toMinorUnits($verifiedAmount) !== $this->toMinorUnits($receipt->trans_amount)
        ) {
            $this->markVerificationFailed($receipt, 'Safaricom status details did not match the stored receipt.');
            return $this->response();
        }

        try {
            $processor->processVerifiedReceipt($receipt);
        } catch (\Throwable $e) {
            Log::error('Verified M-PESA payment could not be posted', [
                'trans_id' => $receipt->trans_id,
                'exception' => $e->getMessage(),
            ]);
            return $this->response('Payment posting will be retried', 1, 500);
        }

        return $this->response();
    }

    public function handleStatusTimeout(Request $request)
    {
        if (! $this->hasValidStatusToken($request)) {
            return $this->response('Unauthorized callback', 1, 403);
        }

        $payload = $request->input('Result', $request->all());
        $originatorId = data_get($payload, 'OriginatorConversationID')
            ?? data_get($payload, 'OriginatorCoversationID');

        if ($originatorId) {
            MpesaTransaction::withoutGlobalScopes()
                ->where('verification_originator_id', $originatorId)
                ->where('processing_status', 'verifying')
                ->update([
                    'processing_status' => 'pending_verification',
                    'processing_error' => 'Safaricom transaction-status query timed out.',
                    'updated_at' => now(),
                ]);
        }

        return $this->response();
    }

    private function persistReceipt(array $data, string $shortcode, int $tenantId): MpesaTransaction
    {
        $existing = MpesaTransaction::withoutGlobalScopes()
            ->where('trans_id', $data['TransID'])
            ->first();

        if ($existing) {
            if ((int) $existing->tenant_id !== $tenantId || $existing->business_short_code !== $shortcode) {
                throw new \RuntimeException('M-PESA transaction ID is already associated with another tenant.');
            }
            return $existing;
        }

        try {
            return DB::transaction(function () use ($data, $shortcode, $tenantId) {
                $receipt = new MpesaTransaction();
                $receipt->transaction_type = $data['TransactionType'] ?? 'C2B';
                $receipt->trans_id = $data['TransID'];
                $receipt->trans_time = $data['TransTime'];
                $receipt->trans_amount = $data['TransAmount'];
                $receipt->business_short_code = $shortcode;
                $receipt->bill_ref_number = $data['BillRefNumber'];
                $receipt->invoice_number = $data['InvoiceNumber'] ?? null;
                $receipt->org_account_balance = $data['OrgAccountBalance'] ?? null;
                $receipt->third_party_trans_id = $data['ThirdPartyTransID'] ?? null;
                $receipt->msisdn = $data['MSISDN'];
                $receipt->first_name = $data['FirstName'] ?? null;
                $receipt->middle_name = $data['MiddleName'] ?? null;
                $receipt->last_name = $data['LastName'] ?? null;
                $receipt->tenant_id = $tenantId;
                $receipt->processing_status = 'pending_verification';
                $receipt->unapplied_amount = $data['TransAmount'];
                $receipt->save();
                return $receipt;
            });
        } catch (QueryException $e) {
            $receipt = MpesaTransaction::withoutGlobalScopes()
                ->where('trans_id', $data['TransID'])
                ->first();

            if ($receipt && (int) $receipt->tenant_id === $tenantId) {
                return $receipt;
            }

            throw $e;
        }
    }

    private function submitVerification(MpesaTransaction $receipt, string $shortcode)
    {
        $claimed = DB::transaction(function () use ($receipt) {
            $locked = MpesaTransaction::withoutGlobalScopes()
                ->whereKey($receipt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->processing_status, ['processed', 'needs_review', 'verification_failed', 'verifying'], true)) {
                return false;
            }

            $locked->processing_status = 'verification_submitting';
            $locked->processing_error = null;
            $locked->save();
            return true;
        });

        if (! $claimed) {
            return $this->response();
        }

        try {
            $token = config('services.mpesa.status_callback_token');
            if (blank($token)) {
                throw new \RuntimeException('M-PESA status callback token is not configured.');
            }

            $service = new MpesaRegistrationService();
            $result = $service->queryTransactionStatus(
                $receipt->trans_id,
                $shortcode,
                $this->statusCallbackUrl('result'),
                $this->statusCallbackUrl('timeout')
            );

            $originatorId = $result['OriginatorConversationID']
                ?? $result['OriginatorCoversationID']
                ?? null;
            if (blank($originatorId)) {
                throw new \RuntimeException('Safaricom did not return a verification correlation ID.');
            }

            MpesaTransaction::withoutGlobalScopes()
                ->whereKey($receipt->id)
                ->update([
                    'processing_status' => 'verifying',
                    'verification_conversation_id' => $result['ConversationID'] ?? null,
                    'verification_originator_id' => $originatorId,
                    'processing_error' => null,
                    'updated_at' => now(),
                ]);

            return $this->response();
        } catch (\Throwable $e) {
            MpesaTransaction::withoutGlobalScopes()
                ->whereKey($receipt->id)
                ->where('processing_status', 'verification_submitting')
                ->update([
                    'processing_status' => 'pending_verification',
                    'processing_error' => $e->getMessage(),
                    'updated_at' => now(),
                ]);

            Log::error('M-PESA transaction verification could not be submitted', [
                'trans_id' => $receipt->trans_id,
                'exception' => $e->getMessage(),
            ]);

            return $this->response('Verification request could not be submitted', 1, 503);
        }
    }

    private function findReceiptForStatusResult(array $result): ?MpesaTransaction
    {
        $originatorId = $result['OriginatorConversationID']
            ?? $result['OriginatorCoversationID']
            ?? null;
        $conversationId = $result['ConversationID'] ?? null;

        if (! $originatorId && ! $conversationId) {
            return null;
        }

        return MpesaTransaction::withoutGlobalScopes()
            ->where(function ($query) use ($originatorId, $conversationId) {
                if ($originatorId) {
                    $query->where('verification_originator_id', $originatorId);
                }
                if ($conversationId) {
                    $method = $originatorId ? 'orWhere' : 'where';
                    $query->{$method}('verification_conversation_id', $conversationId);
                }
            })
            ->first();
    }

    private function resultParameters(array $result): array
    {
        $parameters = data_get($result, 'ResultParameters.ResultParameter', []);
        $values = [];
        if (isset($parameters['Key'])) {
            $parameters = [$parameters];
        }

        foreach (is_array($parameters) ? $parameters : [] as $parameter) {
            if (is_array($parameter) && isset($parameter['Key']) && array_key_exists('Value', $parameter)) {
                $values[$parameter['Key']] = $parameter['Value'];
            }
        }

        return $values;
    }

    private function markVerificationFailed(MpesaTransaction $receipt, string $reason): void
    {
        MpesaTransaction::withoutGlobalScopes()
            ->whereKey($receipt->id)
            ->whereNotIn('processing_status', ['processed', 'needs_review'])
            ->update([
                'processing_status' => 'verification_failed',
                'processing_error' => $reason,
                'unapplied_amount' => DB::raw('trans_amount - applied_amount'),
                'updated_at' => now(),
            ]);
    }

    private function statusCallbackUrl(string $endpoint): string
    {
        $token = (string) config('services.mpesa.status_callback_token');
        $configuredUrl = config("services.mpesa.status_{$endpoint}_url");
        $url = $configuredUrl ?: rtrim(config('app.url'), '/') . "/v2/safpay/status/{$endpoint}";

        if (! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new \RuntimeException("The M-PESA status {$endpoint} URL must be a public HTTPS URL.");
        }

        $parts = parse_url($url);
        $query = [];
        parse_str($parts['query'] ?? '', $query);
        $query['token'] = $token;

        $authority = $parts['host'];
        if (isset($parts['port'])) {
            $authority .= ':' . $parts['port'];
        }

        return $parts['scheme'] . '://' . $authority
            . ($parts['path'] ?? '')
            . '?' . http_build_query($query);
    }

    private function hasValidStatusToken(Request $request): bool
    {
        $expected = (string) config('services.mpesa.status_callback_token');
        $provided = (string) $request->query('token', '');

        return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
    }

    private function toMinorUnits($amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function response(string $message = 'Accepted', int $code = 0, int $status = 200)
    {
        return response()->json([
            'ResultCode' => $code,
            'ResultDesc' => $message,
        ], $status);
    }
}
