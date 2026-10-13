<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Transaction */
class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'merchant_name' => $this->merchant_name,
            'notes' => $this->notes,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'booked_at' => $this->booked_at->format('Y-m-d'),
            'type' => $this->type,
            'is_reconciled' => (bool) $this->is_reconciled,
            'bank_account' => $this->bankAccount
                ? ['id' => $this->bankAccount->id, 'name' => $this->bankAccount->name]
                : null,
            'category' => $this->category
                ? [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                    'icon' => $this->category->icon,
                    'color' => $this->category->color,
                ]
                : null,
            'debt_name' => $this->debt->name ?? null,
            'investment_name' => $this->investment->name ?? null,
        ];
    }
}
