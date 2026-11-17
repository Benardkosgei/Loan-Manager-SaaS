<?php

namespace App\Http\Controllers;

use App\Services\MpesaRegistrationService;
use Illuminate\Http\Request;
use App\Models\TenantSetting;
use Illuminate\Support\Facades\Log;

class TenantMpesaController extends Controller
{
    /**
     * Registers M-PESA callback URLs for a specific tenant
     */
    public function registerCallbackForTenant($tenantId)
    {
        // 🔹 Retrieve tenant settings from database
         // Fetch shortcode from tenant_settings
        $tenant = TenantSetting::where('tenant_id', $tenantId)
            ->where('name', 'tenant_shortcode')
            ->first();

        

        if (!$tenant) {
            return response()->json(['error' => 'Tenant not found'], 404);
        }

        // 🔹 Initialize M-PESA registration service
        $service = new MpesaRegistrationService(
            $tenant->mpesa_consumer_key,
            $tenant->mpesa_consumer_secret,
            $tenant->is_sandbox
        );

        // 🔹 Use your shared callback URL
        $confirmationUrl = 'https://cladfy.app/collections/mpesa/callback';
        $validationUrl   = 'https://cladfy.app/collections/mpesa/callback';

        // 🔹 Register URL via M-PESA Daraja API
        try {
            $response = $service->registerUrl(
                $tenant->mpesa_shortcode,
                $confirmationUrl,
                $validationUrl
            );

            Log::info("Tenant {$tenantId} M-PESA callback registered", $response);

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error("Error registering M-PESA URL for tenant {$tenantId}: " . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
