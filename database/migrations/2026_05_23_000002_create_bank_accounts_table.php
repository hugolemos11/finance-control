<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nordigen_account_id')->unique();
            $table->string('nordigen_requisition_id');
            $table->string('name');
            $table->string('iban')->nullable();
            $table->string('bank_name');
            $table->char('currency', 3)->default('EUR');
            $table->decimal('balance', 15, 2)->default(0);
            $table->timestamp('balance_updated_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
