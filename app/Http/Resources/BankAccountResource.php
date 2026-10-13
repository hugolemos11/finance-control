<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\BankAccount */
class BankAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isSavings = $this->type === 'savings';

        return [
            'id' => $this->id,
            'name' => $this->name,
            'bank_name' => $this->bank_name ?? ($this->is_manual ? 'Manual' : '—'),
            'iban' => $this->iban,
            'balance' => (float) $this->balance,
            'currency' => $this->currency,
            'balance_updated_at' => $this->balance_updated_at?->format('Y-m-d H:i') ?? 'Nunca',
            'is_active' => $this->is_active,
            'is_manual' => $this->is_manual,
            'type' => $this->type ?? 'checking',
            'type_label' => $this->typeLabel(),
            // Savings interest data
            'interest_rate' => $this->interest_rate,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'start_date_label' => $this->start_date?->format('d/m/Y'),
            'maturity_date' => $this->maturity_date?->format('Y-m-d'),
            'maturity_date_label' => $this->maturity_date?->format('d/m/Y'),
            'days_elapsed' => $isSavings ? $this->daysElapsed() : null,
            'days_to_maturity' => $isSavings ? $this->daysToMaturity() : null,
            'total_days' => $isSavings ? $this->totalDays() : null,
            'earned_gross' => $isSavings ? $this->earnedGross() : null,
            'earned_net' => $isSavings ? $this->earnedNet() : null,
            'projected_gross' => $isSavings ? $this->projectedGross() : null,
            'projected_net' => $isSavings ? $this->projectedNet() : null,
            'total_gross' => $isSavings ? $this->totalGross() : null,
            'total_net' => $isSavings ? $this->totalNet() : null,
        ];
    }
}
