<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'investment_id',
        'type',
        'units',
        'price',
        'fees',
        'transacted_at',
        'notes',
    ];

    protected $casts = [
        'units' => 'decimal:6',
        'price' => 'decimal:4',
        'fees' => 'decimal:2',
        'transacted_at' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function investment(): BelongsTo
    {
        return $this->belongsTo(Investment::class);
    }
}
