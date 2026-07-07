<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nordigen_transaction_id')->nullable()->unique();
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3);
            $table->string('description');
            $table->string('merchant_name')->nullable();
            $table->date('booked_at');
            $table->enum('type', ['income', 'expense', 'transfer']);
            $table->boolean('is_reconciled')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes for optimal search, reporting, and filtering
            $table->index('booked_at');
            $table->index('user_id');
            $table->index('bank_account_id');
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
