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
        Schema::table('bank_accounts', function (Blueprint $table) {
            // Allow manual accounts (no Nordigen required)
            $table->boolean('is_manual')->default(false)->after('is_active');
            $table->string('type')->default('checking')->after('is_manual'); // checking | savings | wallet

            // Make nordigen fields nullable so manual accounts don't need them
            $table->string('nordigen_account_id')->nullable()->change();
            $table->string('nordigen_requisition_id')->nullable()->change();
            $table->string('bank_name')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn(['is_manual', 'type']);
            $table->string('nordigen_account_id')->nullable(false)->change();
            $table->string('nordigen_requisition_id')->nullable(false)->change();
            $table->string('bank_name')->nullable(false)->change();
        });
    }
};
