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
        Schema::create('member_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('group_code', 50)->nullable();
            $table->unsignedBigInteger('leader_id')->nullable();
            $table->text('description')->nullable();
            $table->date('formation_date')->nullable();
            $table->string('meeting_frequency', 50)->nullable(); // Weekly, Monthly, etc.
            $table->string('meeting_day', 20)->nullable(); // Monday, Tuesday, etc.
            $table->time('meeting_time')->nullable();
            $table->text('meeting_location')->nullable();
            $table->tinyInteger('status')->default(1); // 1=Active, 0=Inactive
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('branch_id')->nullable();
            $table->bigInteger('created_user_id')->nullable();
            $table->bigInteger('updated_user_id')->nullable();
            $table->timestamps();

            $table->foreign('leader_id')->references('id')->on('members')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_groups');
    }
};
