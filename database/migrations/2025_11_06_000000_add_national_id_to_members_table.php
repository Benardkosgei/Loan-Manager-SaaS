<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('members', 'national_id')) {
            Schema::table('members', function (Blueprint $table) {
                $table->string('national_id', 50)->nullable()->after('email');
                // Composite index to accelerate tenant-scoped lookups by national_id
                $table->index(['tenant_id', 'national_id'], 'members_tenant_id_national_id_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('members', 'national_id')) {
            Schema::table('members', function (Blueprint $table) {
                // Drop index if exists, then column
                try {
                    $table->dropIndex('members_tenant_id_national_id_index');
                } catch (\Throwable $e) {
                    // index might not exist; ignore
                }
                $table->dropColumn('national_id');
            });
        }
    }
};


