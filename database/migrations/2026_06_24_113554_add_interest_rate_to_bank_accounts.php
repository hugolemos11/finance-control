<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            // Annual interest rate in %, e.g. 3.50 = 3.50%
            $table->decimal('interest_rate', 5, 2)->nullable()->after('type');
            // When the savings plan matures (optional)
            $table->date('maturity_date')->nullable()->after('interest_rate');
        });
    }

    public function down(): void
    {
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn(['interest_rate', 'maturity_date']);
        });
    }
};
