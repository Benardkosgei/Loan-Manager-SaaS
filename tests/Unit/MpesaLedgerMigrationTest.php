<?php

namespace Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MpesaLedgerMigrationTest extends TestCase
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

        Schema::create('mpesa_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('trans_id')->unique();
            $table->timestamps();
        });
        Schema::create('loan_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->timestamps();
        });
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_it_adds_and_removes_mpesa_verification_and_ledger_links(): void
    {
        $migration = require base_path('database/migrations/2026_12_03_000001_add_mpesa_processing_and_ledger_links.php');

        $migration->up();

        $this->assertTrue(Schema::hasColumn('mpesa_transactions', 'processing_status'));
        $this->assertTrue(Schema::hasColumn('mpesa_transactions', 'unapplied_amount'));
        $this->assertTrue(Schema::hasColumn('loan_payments', 'mpesa_transaction_id'));
        $this->assertTrue(Schema::hasColumn('bank_transactions', 'mpesa_transaction_id'));

        $migration->down();

        $this->assertFalse(Schema::hasColumn('mpesa_transactions', 'processing_status'));
        $this->assertFalse(Schema::hasColumn('loan_payments', 'mpesa_transaction_id'));
        $this->assertFalse(Schema::hasColumn('bank_transactions', 'mpesa_transaction_id'));
    }
}
