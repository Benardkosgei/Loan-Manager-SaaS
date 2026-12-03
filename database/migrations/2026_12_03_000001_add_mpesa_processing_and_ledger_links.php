<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mpesa_transactions', function (Blueprint $table) {
            $table->string('processing_status', 32)->default('legacy')->index();
            $table->text('processing_error')->nullable();
            $table->string('verification_conversation_id')->nullable()->unique();
            $table->string('verification_originator_id')->nullable()->unique();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('matched_loan_id')->nullable();
            $table->decimal('applied_amount', 10, 2)->default(0);
            $table->decimal('unapplied_amount', 10, 2)->default(0);
        });

        Schema::table('loan_payments', function (Blueprint $table) {
            $table->foreignId('mpesa_transaction_id')
                ->nullable()
                ->after('transaction_id')
                ->constrained('mpesa_transactions')
                ->nullOnDelete();
        });

        Schema::table('bank_transactions', function (Blueprint $table) {
            $table->foreignId('mpesa_transaction_id')
                ->nullable()
                ->unique()
                ->constrained('mpesa_transactions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bank_transactions', function (Blueprint $table) {
            $table->dropForeign(['mpesa_transaction_id']);
            $table->dropUnique(['mpesa_transaction_id']);
            $table->dropColumn('mpesa_transaction_id');
        });

        Schema::table('loan_payments', function (Blueprint $table) {
            $table->dropForeign(['mpesa_transaction_id']);
            $table->dropColumn('mpesa_transaction_id');
        });

        Schema::table('mpesa_transactions', function (Blueprint $table) {
            $table->dropUnique(['verification_conversation_id']);
            $table->dropUnique(['verification_originator_id']);
            $table->dropIndex(['processing_status']);
            $table->dropColumn([
                'processing_status',
                'processing_error',
                'verification_conversation_id',
                'verification_originator_id',
                'verified_at',
                'matched_loan_id',
                'applied_amount',
                'unapplied_amount',
            ]);
        });
    }
};
