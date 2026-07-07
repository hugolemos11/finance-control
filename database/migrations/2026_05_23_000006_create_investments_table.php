<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('ticker')->nullable();
            $table->enum('type', ['stock', 'etf', 'bond', 'crypto', 'ppr', 'other']);
            $table->decimal('units', 15, 6)->default(0);
            $table->decimal('avg_buy_price', 15, 4)->default(0);
            $table->char('currency', 3)->default('EUR');
            $table->decimal('current_price', 15, 4)->nullable();
            $table->timestamp('price_updated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investments');
    }
};
