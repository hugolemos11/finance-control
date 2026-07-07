<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Investment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'ticker',
        'type',
        'units',
        'avg_buy_price',
        'currency',
        'current_price',
        'price_updated_at',
        'interest_rate',
    ];

    protected $casts = [
        'units' => 'decimal:6',
        'avg_buy_price' => 'decimal:4',
        'current_price' => 'decimal:4',
        'price_updated_at' => 'datetime',
        'interest_rate' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InvestmentTransaction::class);
    }

    public function bankTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
