<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;

class BankAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nordigen_account_id',
        'nordigen_requisition_id',
        'name',
        'iban',
        'bank_name',
        'currency',
        'balance',
        'balance_updated_at',
        'is_active',
        'is_manual',
        'type',
        'interest_rate',
        'start_date',
        'maturity_date',
    ];

    protected $casts = [
        'balance'            => 'decimal:2',
        'balance_updated_at' => 'datetime',
        'is_active'          => 'boolean',
        'is_manual'          => 'boolean',
        'interest_rate'      => 'float',
        'start_date'         => 'date',
        'maturity_date'      => 'date',
    ];

    /** Portuguese IRS withholding tax on interest (flat rate). */
    const IRS_RATE = 0.28;

    /**
     * Return the display label for the account type.
     */
    public function typeLabel(): string
    {
        return match ($this->type) {
            'savings' => 'Poupança',
            'wallet'  => 'Carteira',
            default   => 'Corrente',
        };
    }

    // ─── Interest helpers (only meaningful for savings accounts) ────────────

    /** Days from start_date to today (already accrued). */
    public function daysElapsed(): int
    {
        if (!$this->start_date) {
            return 0;
        }
        return (int) $this->start_date->startOfDay()->diffInDays(now()->startOfDay());
    }

    /** Days from today to maturity_date (remaining). Falls back to 365 if not set. */
    public function daysToMaturity(): int
    {
        if ($this->maturity_date) {
            $days = (int) now()->startOfDay()->diffInDays($this->maturity_date, false);
            return max($days, 0);
        }
        return 365;
    }

    /** Total days of the savings plan (start → maturity, or start → start+365). */
    public function totalDays(): int
    {
        return $this->daysElapsed() + $this->daysToMaturity();
    }

    /** Interest ALREADY earned from start_date until today (gross). */
    public function earnedGross(): float
    {
        if (!$this->interest_rate || $this->interest_rate <= 0 || $this->daysElapsed() === 0) {
            return 0.0;
        }
        return (float) $this->balance * ($this->interest_rate / 100) * ($this->daysElapsed() / 365);
    }

    /** Interest already earned, after 28% IRS. */
    public function earnedNet(): float
    {
        return $this->earnedGross() * (1 - self::IRS_RATE);
    }

    /** Interest STILL TO EARN from today until maturity (gross). */
    public function projectedGross(): float
    {
        if (!$this->interest_rate || $this->interest_rate <= 0) {
            return 0.0;
        }
        return (float) $this->balance * ($this->interest_rate / 100) * ($this->daysToMaturity() / 365);
    }

    /** Interest still to earn, after 28% IRS. */
    public function projectedNet(): float
    {
        return $this->projectedGross() * (1 - self::IRS_RATE);
    }

    /** Total gross over the full plan period (earned + projected). */
    public function totalGross(): float
    {
        return $this->earnedGross() + $this->projectedGross();
    }

    /** Total net over the full plan (earned + projected), after IRS. */
    public function totalNet(): float
    {
        return $this->earnedNet() + $this->projectedNet();
    }

    /**
     * @deprecated Use earnedGross/projectedGross instead.
     * Kept for backward-compat; returns projectedGross.
     */
    public function grossInterest(): float { return $this->projectedGross(); }

    /** @deprecated */
    public function netInterest(): float { return $this->projectedNet(); }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function debts(): HasMany
    {
        return $this->hasMany(Debt::class);
    }

    protected static function booted(): void
    {
        static::updated(function (BankAccount $bankAccount) {
            Log::info("Conta bancária atualizada: ID {$bankAccount->id} ({$bankAccount->name})");
        });
    }
}
