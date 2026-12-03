<?php

namespace Tests\Unit;

use App\Models\MpesaTransaction;
use App\Services\MpesaPaymentProcessor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MpesaPaymentProcessorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        $this->createTables();
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_it_posts_a_verified_receipt_once_using_exact_minor_units(): void
    {
        $receipt = MpesaTransaction::create([
            'trans_id' => 'TEST123',
            'transaction_type' => 'CustomerPayBillOnline',
            'trans_time' => '20261210120000',
            'trans_amount' => '200.00',
            'business_short_code' => '123456',
            'bill_ref_number' => '12345678',
            'msisdn' => '254700000000',
            'tenant_id' => 1,
            'unapplied_amount' => '200.00',
        ]);

        $processor = new MpesaPaymentProcessor();
        $processor->processVerifiedReceipt($receipt);
        $processor->processVerifiedReceipt($receipt->fresh());

        $this->assertSame('processed', $receipt->fresh()->processing_status);
        $this->assertSame('200.00', $receipt->fresh()->applied_amount);
        $this->assertSame('0.00', $receipt->fresh()->unapplied_amount);
        $this->assertSame(1, DB::table('bank_transactions')->count());
        $this->assertSame(1, DB::table('loan_payments')->count());
        $this->assertMoney('3.00', DB::table('loan_payments')->value('late_penalties'));
        $this->assertMoney('25.75', DB::table('loan_payments')->value('interest'));
        $this->assertMoney('197.00', DB::table('loan_payments')->value('repayment_amount'));
        $this->assertMoney('171.25', DB::table('loans')->value('total_paid'));
        $this->assertMoney('279.00', DB::table('loan_repayments')->value('principal_amount'));
    }

    public function test_it_holds_receipts_when_a_member_has_multiple_active_loans(): void
    {
        DB::table('loans')->insert([
            [
                'tenant_id' => 1,
                'borrower_id' => 1,
                'status' => 1,
                'total_paid' => '0.00',
                'applied_amount' => '500.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tenant_id' => 1,
                'borrower_id' => 1,
                'status' => 1,
                'total_paid' => '0.00',
                'applied_amount' => '500.00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $receipt = MpesaTransaction::create([
            'trans_id' => 'TEST456',
            'transaction_type' => 'CustomerPayBillOnline',
            'trans_time' => '20261210120000',
            'trans_amount' => '75.00',
            'business_short_code' => '123456',
            'bill_ref_number' => '12345678',
            'msisdn' => '254700000000',
            'tenant_id' => 1,
            'unapplied_amount' => '75.00',
        ]);

        (new MpesaPaymentProcessor())->processVerifiedReceipt($receipt);

        $this->assertSame('needs_review', $receipt->fresh()->processing_status);
        $this->assertSame('75.00', $receipt->fresh()->unapplied_amount);
        $this->assertSame(1, DB::table('bank_transactions')->count());
        $this->assertSame(0, DB::table('loan_payments')->count());
    }

    private function createTables(): void
    {
        Schema::create('currency', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('user_type');
            $table->timestamps();
        });
        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
            $table->text('value')->nullable();
            $table->timestamps();
        });
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('currency_id');
            $table->date('opening_date');
            $table->timestamps();
        });
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('mpesa_transaction_id')->unique();
            $table->date('trans_date');
            $table->unsignedBigInteger('bank_account_id');
            $table->decimal('amount', 10, 2);
            $table->string('dr_cr');
            $table->string('type');
            $table->unsignedTinyInteger('status');
            $table->text('description');
            $table->unsignedBigInteger('created_user_id');
            $table->timestamps();
        });
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('national_id');
            $table->unsignedTinyInteger('status');
            $table->timestamps();
        });
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedTinyInteger('status');
            $table->decimal('total_paid', 10, 2)->nullable();
            $table->decimal('applied_amount', 10, 2);
            $table->timestamps();
        });
        Schema::create('loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('loan_id');
            $table->date('repayment_date');
            $table->decimal('amount_to_pay', 10, 2);
            $table->decimal('penalty', 10, 2);
            $table->decimal('principal_amount', 10, 2);
            $table->decimal('interest', 10, 2);
            $table->decimal('balance', 10, 2);
            $table->unsignedTinyInteger('status');
            $table->timestamps();
        });
        Schema::create('loan_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('loan_id');
            $table->unsignedBigInteger('member_id');
            $table->unsignedBigInteger('repayment_id');
            $table->unsignedBigInteger('mpesa_transaction_id')->nullable();
            $table->date('paid_at');
            $table->decimal('late_penalties', 10, 2);
            $table->decimal('interest', 10, 2);
            $table->decimal('repayment_amount', 10, 2);
            $table->decimal('total_amount', 10, 2);
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->timestamps();
        });
        Schema::create('mpesa_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('trans_id')->unique();
            $table->string('transaction_type');
            $table->string('trans_time');
            $table->decimal('trans_amount', 10, 2);
            $table->string('business_short_code');
            $table->string('bill_ref_number')->nullable();
            $table->string('msisdn');
            $table->unsignedBigInteger('tenant_id');
            $table->string('processing_status')->default('legacy');
            $table->text('processing_error')->nullable();
            $table->string('verification_conversation_id')->nullable();
            $table->string('verification_originator_id')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('matched_loan_id')->nullable();
            $table->decimal('applied_amount', 10, 2)->default(0);
            $table->decimal('unapplied_amount', 10, 2)->default(0);
            $table->timestamps();
        });

        DB::table('currency')->insert(['id' => 1, 'name' => 'KES']);
        DB::table('users')->insert(['id' => 1, 'tenant_id' => 1, 'user_type' => 'admin']);
        DB::table('tenant_settings')->insert([
            'tenant_id' => 1,
            'name' => 'mpesa_clearing_bank_account_id',
            'value' => '1',
        ]);
        DB::table('bank_accounts')->insert([
            'id' => 1,
            'tenant_id' => 1,
            'currency_id' => 1,
            'opening_date' => '2020-01-01',
        ]);
        DB::table('members')->insert([
            'id' => 1,
            'tenant_id' => 1,
            'national_id' => '12345678',
            'status' => 1,
        ]);
        DB::table('loans')->insert([
            'id' => 1,
            'tenant_id' => 1,
            'borrower_id' => 1,
            'status' => 1,
            'total_paid' => '0.00',
            'applied_amount' => '1000.00',
        ]);
        DB::table('loan_repayments')->insert([
            'id' => 1,
            'tenant_id' => 1,
            'loan_id' => 1,
            'repayment_date' => '2026-12-07',
            'amount_to_pay' => '476.00',
            'penalty' => '1.00',
            'principal_amount' => '450.25',
            'interest' => '25.75',
            'balance' => '450.25',
            'status' => 0,
        ]);
    }

    private function assertMoney(string $expected, $actual): void
    {
        $this->assertSame($expected, number_format((float) $actual, 2, '.', ''));
    }
}
