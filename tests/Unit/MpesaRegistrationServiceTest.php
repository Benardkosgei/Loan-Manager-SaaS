<?php

namespace Tests\Unit;

use App\Services\MpesaRegistrationService;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MpesaRegistrationServiceTest extends TestCase
{
    public function test_it_submits_the_daraja_transaction_status_query_payload(): void
    {
        config([
            'services.mpesa.consumer_key' => 'consumer-key',
            'services.mpesa.consumer_secret' => 'consumer-secret',
            'services.mpesa.environment' => 'sandbox',
            'services.mpesa.initiator_name' => 'test-initiator',
            'services.mpesa.security_credential' => 'encrypted-credential',
        ]);
        Http::fake([
            'https://sandbox.safaricom.co.ke/oauth/v1/generate*' => Http::response([
                'access_token' => 'test-access-token',
            ]),
            'https://sandbox.safaricom.co.ke/mpesa/transactionstatus/v1/query' => Http::response([
                'ResponseCode' => '0',
                'OriginatorConversationID' => 'originator-1',
            ]),
        ]);

        $result = (new MpesaRegistrationService())->queryTransactionStatus(
            'ABC123',
            '123456',
            'https://easyget.wuaze.com/v2/safpay/status/result?token=secret',
            'https://easyget.wuaze.com/v2/safpay/status/timeout?token=secret'
        );

        $this->assertSame('originator-1', $result['OriginatorConversationID']);
        Http::assertSent(function (ClientRequest $request) {
            $data = $request->data();

            return str_contains($request->url(), '/mpesa/transactionstatus/v1/query')
                && $data['CommandID'] === 'TransactionStatusQuery'
                && $data['TransactionID'] === 'ABC123'
                && $data['PartyA'] === '123456'
                && $data['IdentifierType'] === '4'
                && $data['ResultURL'] === 'https://easyget.wuaze.com/v2/safpay/status/result?token=secret'
                && $data['QueueTimeOutURL'] === 'https://easyget.wuaze.com/v2/safpay/status/timeout?token=secret';
        });
    }
}
