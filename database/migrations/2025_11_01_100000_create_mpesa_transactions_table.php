<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mpesa_transactions', function (Blueprint $table) {
            $table->id();

            // M-Pesa Transaction Details
            $table->string('trans_id')->unique()->comment('The M-Pesa Transaction ID');
            $table->string('transaction_type')->comment('Type of transaction, e.g., CustomerPayBillOnline');
            $table->string('trans_time')->comment('The M-Pesa transaction time (YYYYMMDDHHIISS)');
            $table->decimal('trans_amount', 10, 2)->comment('Amount transacted');
            $table->string('business_short_code');
            $table->string('bill_ref_number')->nullable()->comment('Account Number/Loan ID/National ID used by the customer');
            $table->string('invoice_number')->nullable();
            $table->decimal('org_account_balance', 10, 2)->nullable();
            $table->string('third_party_trans_id')->nullable();
            $table->string('msisdn')->comment('Customer phone number');
            
            // Customer Details
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();

            // System/Tenant Integration
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mpesa_transactions');
    }
};
