<?php

namespace App\Http\Controllers;

use App\Services\MpesaRegistrationService;
use Illuminate\Support\Facades\Log;

class TenantMpesaController extends Controller
{
    /**
     * Registers M-PESA callback URLs for a specific tenant
     */
    public function registerCallbackForTenant()
    {
        $tenantId = app('tenant')->id;
        $shortcode = get_tenant_option('tenant_shortcode', '', $tenantId);
        $callbackUrl = config('services.mpesa.callback_url');

        if (blank($shortcode) || blank($callbackUrl)) {
            return back()->with('error', _lang('Configure the M-PESA shortcode and callback URL first.'));
        }

        try {
            $service = new MpesaRegistrationService();
            $response = $service->registerUrl($shortcode, $callbackUrl);

            Log::info("Tenant {$tenantId} M-PESA callback registered", $response);
            return back()->with('success', _lang('M-PESA callback registered successfully.'));
        } catch (\Exception $e) {
            Log::error("Error registering M-PESA URL for tenant {$tenantId}: " . $e->getMessage());
            return back()->with('error', _lang('Unable to register the M-PESA callback. Check the application logs.'));
        }
    }
}
