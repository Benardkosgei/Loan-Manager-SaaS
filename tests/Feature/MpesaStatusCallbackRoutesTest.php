<?php

namespace Tests\Feature;

use Tests\TestCase;

class MpesaStatusCallbackRoutesTest extends TestCase
{
    public function test_daraja_status_callback_routes_are_registered_as_post_endpoints(): void
    {
        $resultRoute = app('router')->getRoutes()->getByName('mpesa.status.result');
        $timeoutRoute = app('router')->getRoutes()->getByName('mpesa.status.timeout');

        $this->assertNotNull($resultRoute);
        $this->assertNotNull($timeoutRoute);
        $this->assertSame('v2/safpay/status/result', $resultRoute->uri());
        $this->assertSame('v2/safpay/status/timeout', $timeoutRoute->uri());
        $this->assertContains('POST', $resultRoute->methods());
        $this->assertContains('POST', $timeoutRoute->methods());
    }
}
