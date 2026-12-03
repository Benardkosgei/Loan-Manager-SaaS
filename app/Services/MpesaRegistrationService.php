<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MpesaRegistrationService
{
    protected $baseUrl;
    protected $consumerKey;
    protected $consumerSecret;

    public function __construct($consumerKey = null, $consumerSecret = null, $environment = null)
    {
        $environment = $environment ?? config('services.mpesa.environment', 'sandbox');
        $this->baseUrl = $environment === 'sandbox'
            ? 'https://sandbox.safaricom.co.ke'
            : 'https://api.safaricom.co.ke';

        $this->consumerKey = $consumerKey ?? config('services.mpesa.consumer_key');
        $this->consumerSecret = $consumerSecret ?? config('services.mpesa.consumer_secret');
    }

    /**
     * Get OAuth access token
     */
    public function getAccessToken()
    {
        if (blank($this->consumerKey) || blank($this->consumerSecret)) {
            throw new \RuntimeException('M-PESA consumer credentials are not configured.');
        }

        $response = Http::timeout(15)
            ->withBasicAuth($this->consumerKey, $this->consumerSecret)
            ->get("{$this->baseUrl}/oauth/v1/generate", [
                'grant_type' => 'client_credentials',
            ]);

        if ($response->failed()) {
            Log::error('Failed to get M-PESA access token', ['status' => $response->status()]);
            throw new \RuntimeException('Unable to get M-PESA access token.');
        }

        $token = $response->json('access_token');
        if (blank($token)) {
            throw new \RuntimeException('M-PESA did not return an access token.');
        }

        return $token;
    }

    /**
     * Register URLs for a tenant's shortcode
     */
    public function registerUrl($shortCode, $confirmationUrl, $validationUrl = null, $responseType = 'Completed')
    {
        if (
            blank($shortCode)
            || blank($confirmationUrl)
            || ! filter_var($confirmationUrl, FILTER_VALIDATE_URL)
            || parse_url($confirmationUrl, PHP_URL_SCHEME) !== 'https'
        ) {
            throw new \InvalidArgumentException('M-PESA shortcode and callback URL are required.');
        }

        $token = $this->getAccessToken();

        $payload = [
            'ShortCode' => (string) $shortCode,
            'ResponseType' => $responseType,
            'ConfirmationURL' => $confirmationUrl,
            'ValidationURL' => $validationUrl ?? $confirmationUrl,
        ];

        $response = Http::timeout(20)
            ->withToken($token)
            ->post("{$this->baseUrl}/mpesa/c2b/v1/registerurl", $payload);

        $responseCode = $response->json('ResponseCode');
        if ($response->failed() || ($responseCode !== null && (string) $responseCode !== '0')) {
            Log::error('M-PESA callback registration failed', [
                'status' => $response->status(),
                'response_code' => $responseCode,
            ]);
            throw new \RuntimeException('M-PESA callback registration was rejected.');
        }

        return $response->json();
    }

    public function queryTransactionStatus(
        string $transactionId,
        string $shortCode,
        string $resultUrl,
        string $timeoutUrl
    ): array {
        $initiatorName = config('services.mpesa.initiator_name');
        $securityCredential = config('services.mpesa.security_credential');

        if (blank($initiatorName) || blank($securityCredential)) {
            throw new \RuntimeException('M-PESA transaction-status credentials are not configured.');
        }

        $payload = [
            'Initiator' => $initiatorName,
            'SecurityCredential' => $securityCredential,
            'CommandID' => 'TransactionStatusQuery',
            'TransactionID' => $transactionId,
            'PartyA' => $shortCode,
            'IdentifierType' => '4',
            'ResultURL' => $resultUrl,
            'QueueTimeOutURL' => $timeoutUrl,
            'Remarks' => 'Verify C2B payment',
            'Occasion' => '',
        ];

        $response = Http::timeout(20)
            ->withToken($this->getAccessToken())
            ->post("{$this->baseUrl}/mpesa/transactionstatus/v1/query", $payload);

        if ($response->failed()) {
            Log::error('M-PESA transaction-status request failed', ['status' => $response->status()]);
            throw new \RuntimeException('Unable to submit M-PESA transaction-status request.');
        }

        $result = $response->json();
        if (! is_array($result) || (string) ($result['ResponseCode'] ?? '') !== '0') {
            Log::error('M-PESA transaction-status request was rejected', [
                'response_code' => is_array($result) ? ($result['ResponseCode'] ?? null) : null,
            ]);
            throw new \RuntimeException('M-PESA rejected the transaction-status request.');
        }

        return $result;
    }
}
