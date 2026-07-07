<?php

namespace App\Services;

use App\Models\CategoryRule;
use Illuminate\Support\Facades\Cache;

class CategoryRuleEngine
{
    /**
     * Classify a transaction to a category using user rules.
     *
     * @param  array|object  $transaction
     * @param  int  $userId
     * @return int|null
     */
    public static function classify($transaction, int $userId): ?int
    {
        // Fetch rules cached for 5 minutes per user to optimize speed
        $rules = Cache::remember("user_rules_{$userId}", 300, function () use ($userId) {
            return CategoryRule::where('user_id', $userId)
                ->orderBy('priority', 'desc')
                ->get()
                ->toArray();
        });

        foreach ($rules as $rule) {
            $field = $rule['field']; // 'description' or 'merchant_name'
            
            // Get field value from either raw array or model object
            $fieldVal = is_array($transaction)
                ? ($transaction[$field] ?? '')
                : ($transaction->$field ?? '');

            if (empty($fieldVal)) {
                continue;
            }

            $operator = $rule['operator']; // 'contains', 'starts_with', 'equals'
            $ruleValue = $rule['value'];

            $isMatch = match ($operator) {
                'contains' => stripos($fieldVal, $ruleValue) !== false,
                'starts_with' => stripos($fieldVal, $ruleValue) === 0,
                'equals' => strcasecmp($fieldVal, $ruleValue) === 0,
                default => false,
            };

            if ($isMatch) {
                return (int) $rule['category_id'];
            }
        }

        return null;
    }

    /**
     * Clear rule cache for a user when rules are created/updated.
     */
    public static function clearCache(int $userId): void
    {
        Cache::forget("user_rules_{$userId}");
    }
}
