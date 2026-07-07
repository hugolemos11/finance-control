<?php

namespace App\Services;

use App\Models\CategoryRule;
use App\Models\Transaction;

class CategoryAutoAssignService
{
    /**
     * Built-in keyword patterns (applied if no user rule matches).
     * Format: ['keyword' => 'category_name']  — matched against description/merchant_name (case-insensitive contains).
     */
    public const BUILT_IN_RULES = [
        // Restauração / Fast food
        'mcdonalds' => 'Restauração',
        'mcdonald' => 'Restauração',
        'burger king' => 'Restauração',
        'kfc' => 'Restauração',
        'subway' => 'Restauração',
        'nandos' => 'Restauração',
        'dominos' => 'Restauração',
        'pizza hut' => 'Restauração',
        'uber eats' => 'Restauração',
        'glovo' => 'Restauração',
        'bolt food' => 'Restauração',
        'zomato' => 'Restauração',
        'telepizza' => 'Restauração',

        // Supermercados
        'continente' => 'Supermercado',
        'pingo doce' => 'Supermercado',
        'lidl' => 'Supermercado',
        'aldi' => 'Supermercado',
        'minipreco' => 'Supermercado',
        'intermarche' => 'Supermercado',
        'mercadona' => 'Supermercado',
        'el corte ingles' => 'Supermercado',

        // Transportes
        'uber' => 'Transportes',
        'bolt' => 'Transportes',
        'cabify' => 'Transportes',
        'cp.pt' => 'Transportes',
        'metro' => 'Transportes',
        'carris' => 'Transportes',
        'ryanair' => 'Transportes',
        'tap air' => 'Transportes',
        'easyjet' => 'Transportes',
        'flixbus' => 'Transportes',
        'renfe' => 'Transportes',

        // Combustível
        'santos da cunha' => 'Combustível',
        'galp' => 'Combustível',
        'bp ' => 'Combustível',
        'repsol' => 'Combustível',
        'cepsa' => 'Combustível',
        'shell' => 'Combustível',

        // Saúde
        'farmacia' => 'Saúde',
        'farmácia' => 'Saúde',
        'wells' => 'Saúde',
        'hospital' => 'Saúde',
        'clinica' => 'Saúde',
        'clínica' => 'Saúde',
        'medico' => 'Saúde',
        'médico' => 'Saúde',
        'dentista' => 'Saúde',
        'dr.consultas' => 'Saúde',

        // Lazer & Entretenimento
        'netflix' => 'Entretenimento',
        'spotify' => 'Entretenimento',
        'youtube premium' => 'Entretenimento',
        'amazon prime' => 'Entretenimento',
        'hbo' => 'Entretenimento',
        'apple tv' => 'Entretenimento',
        'disney' => 'Entretenimento',
        'steam' => 'Entretenimento',
        'playstation' => 'Entretenimento',
        'xbox' => 'Entretenimento',
        'nintendo' => 'Entretenimento',
        'cinema' => 'Entretenimento',
        'nos ' => 'Entretenimento',

        // Telecomunicações
        'meo' => 'Telecomunicações',
        'nos ' => 'Telecomunicações',
        'vodafone' => 'Telecomunicações',
        'nowo' => 'Telecomunicações',

        // Compras online
        'amazon' => 'Compras Online',
        'aliexpress' => 'Compras Online',
        'shein' => 'Compras Online',
        'zara' => 'Compras Online',
        'h&m' => 'Compras Online',
        'fnac' => 'Compras Online',
        'worten' => 'Compras Online',
        'paypal' => 'Compras Online',

        // Habitação / Utilities
        'edp ' => 'Habitação',
        'endesa' => 'Habitação',
        'epal' => 'Habitação',
        'seguro' => 'Seguros',
        'fidelidade' => 'Seguros',
        'ageas' => 'Seguros',
        'allianz' => 'Seguros',

        // Ginásio
        'holmes place' => 'Ginásio',
        'fitness hut' => 'Ginásio',
        'clubevidasport' => 'Ginásio',
        'solinca' => 'Ginásio',
        'ginasio' => 'Ginásio',
        'ginásio' => 'Ginásio',

        // Educação
        'udemy' => 'Educação',
        'coursera' => 'Educação',
        'duolingo' => 'Educação',
        'escola' => 'Educação',
        'universidade' => 'Educação',
        'propinas' => 'Educação',

        // Café
        'starbucks' => 'Café',
        'delta cafes' => 'Café',
        'delta café' => 'Café',
        'pastelaria' => 'Café',
        'padaria' => 'Café',
    ];

    /**
     * Try to assign a category to the given transaction.
     * Priority: user-defined rules (by priority desc) → built-in keyword rules.
     * Only assigns if category_id is null.
     */
    public function assign(Transaction $transaction): bool
    {
        if ($transaction->category_id !== null) {
            return false;
        }

        $userId = $transaction->user_id;
        $searchText = strtolower(($transaction->merchant_name ?? '') . ' ' . ($transaction->description ?? ''));

        // 1. User-defined rules, ordered by priority descending
        $rules = CategoryRule::where('user_id', $userId)
            ->with('category')
            ->orderBy('priority', 'desc')
            ->get();

        foreach ($rules as $rule) {
            if ($this->matches($rule, $searchText)) {
                $transaction->category_id = $rule->category_id;
                $transaction->save();
                return true;
            }
        }

        // 2. Built-in keyword rules (match against category name)
        foreach (self::BUILT_IN_RULES as $keyword => $categoryName) {
            if (str_contains($searchText, strtolower($keyword))) {
                // Look up user's category with this name
                $category = \App\Models\Category::where('user_id', $userId)
                    ->whereRaw('LOWER(name) = ?', [strtolower($categoryName)])
                    ->first();

                if ($category) {
                    $transaction->category_id = $category->id;
                    $transaction->save();
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if a CategoryRule matches the given lowercased search text.
     */
    private function matches(CategoryRule $rule, string $text): bool
    {
        $value = strtolower($rule->value);

        return match ($rule->operator) {
            'contains' => str_contains($text, $value),
            'starts_with' => str_starts_with($text, $value),
            'equals' => $text === $value,
            default => false,
        };
    }
}
