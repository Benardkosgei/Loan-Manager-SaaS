<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MpesaRegistrationService
{
    protected $baseUrl;
    protected $consumerKey;
    protected $consumerSecret;

    public function __construct($consumerKey = null, $consumerSecret = null, $isSandbox = true)
    {
        $this->baseUrl = $isSandbox
            ? 'https://sandbox.safaricom.co.ke'
            : 'https://api.safaricom.co.ke';

        $this->consumerKey = $consumerKey ?? env('MPESA_CONSUMER_KEY');
        $this->consumerSecret = $consumerSecret ?? env('MPESA_CONSUMER_SECRET');
    }

    /**
     * Get OAuth access token
     */
    public function getAccessToken()
    {
        $credentials = base64_encode("{$this->consumerKey}:{$this->consumerSecret}");

        $response = Http::withHeaders([
            'Authorization' => "Basic {$credentials}"
        ])->get("{$this->baseUrl}/oauth/v1/generate?grant_type=client_credentials");

        if ($response->failed()) {
            Log::error('Failed to get M-PESA access token', $response->json());
            throw new \Exception('Unable to get M-PESA access token');
        }

        return $response['access_token'];
    }

    /**
     * Register URLs for a tenant's shortcode
     */
    public function registerUrl($shortCode, $confirmationUrl, $validationUrl = null, $responseType = 'Completed')
    {
        $token = $this->getAccessToken();

        $payload = [
            'ShortCode' => $shortCode,
            'ResponseType' => $responseType,
            'ConfirmationURL' => $confirmationUrl,
            'ValidationURL' => $validationUrl ?? $confirmationUrl,
        ];

        $response = Http::withToken($token)
            ->post("{$this->baseUrl}/mpesa/c2b/v1/registerurl", $payload);

        Log::info('M-PESA URL registration response', $response->json());

        return $response->json();
    }
}
