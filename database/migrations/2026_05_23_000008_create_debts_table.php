<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['mortgage', 'car', 'personal', 'credit_card', 'other']);
            $table->decimal('principal', 15, 2);
            $table->decimal('current_balance', 15, 2);
            $table->decimal('interest_rate', 6, 4); // e.g. 0.0325
            $table->decimal('monthly_payment', 10, 2);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->foreignId('bank_account_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debts');
    }
};
