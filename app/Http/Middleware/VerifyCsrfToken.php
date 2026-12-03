<?php
namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'v2/safpay/callback',
        '/v2/safpay/callback',
        'v2/safpay/status/result',
        '/v2/safpay/status/result',
        'v2/safpay/status/timeout',
        '/v2/safpay/status/timeout',
    ];
}
