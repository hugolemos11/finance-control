<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Default categories to seed for every user.
     */
    public static function defaultCategories(): array
    {
        return [
            // Despesas
            ['name' => 'Supermercado',          'icon' => '🛒', 'color' => '#10B981', 'type' => 'expense'],
            ['name' => 'Restaurantes & Café',    'icon' => '🍔', 'color' => '#F59E0B', 'type' => 'expense'],
            ['name' => 'Combustível',            'icon' => '⛽', 'color' => '#EF4444', 'type' => 'expense'],
            ['name' => 'Saúde & Médicos',        'icon' => '🩺', 'color' => '#3B82F6', 'type' => 'expense'],
            ['name' => 'Farmácia',               'icon' => '💊', 'color' => '#60A5FA', 'type' => 'expense'],
            ['name' => 'Telecomunicações',       'icon' => '📱', 'color' => '#8B5CF6', 'type' => 'expense'],
            ['name' => 'Electricidade',          'icon' => '⚡', 'color' => '#FCD34D', 'type' => 'expense'],
            ['name' => 'Água',                   'icon' => '💧', 'color' => '#93C5FD', 'type' => 'expense'],
            ['name' => 'Gás',                    'icon' => '🔥', 'color' => '#F97316', 'type' => 'expense'],
            ['name' => 'Renda / Hipoteca',       'icon' => '🏠', 'color' => '#6B7280', 'type' => 'expense'],
            ['name' => 'Transportes Públicos',   'icon' => '🎫', 'color' => '#06B6D4', 'type' => 'expense'],
            ['name' => 'Lazer & Cinema',         'icon' => '🎬', 'color' => '#EC4899', 'type' => 'expense'],
            ['name' => 'Viagens',                'icon' => '✈️',  'color' => '#14B8A6', 'type' => 'expense'],
            ['name' => 'Vestuário & Moda',       'icon' => '👕', 'color' => '#F43F5E', 'type' => 'expense'],
            ['name' => 'Educação',               'icon' => '📚', 'color' => '#6366F1', 'type' => 'expense'],
            ['name' => 'Seguros',                'icon' => '🛡️', 'color' => '#34D399', 'type' => 'expense'],
            ['name' => 'Carro & Manutenção',     'icon' => '🔧', 'color' => '#4B5563', 'type' => 'expense'],
            ['name' => 'Prendas & Donativos',    'icon' => '🎁', 'color' => '#F472B6', 'type' => 'expense'],
            ['name' => 'Animais de Estimação',   'icon' => '🐱', 'color' => '#D97706', 'type' => 'expense'],
            ['name' => 'Assinaturas',            'icon' => '📺', 'color' => '#A78BFA', 'type' => 'expense'],
            ['name' => 'Casa & Decoração',       'icon' => '🛋️', 'color' => '#9CA3AF', 'type' => 'expense'],
            ['name' => 'Impostos & Estado',      'icon' => '🏛️', 'color' => '#64748B', 'type' => 'expense'],

            // Receitas
            ['name' => 'Salário',                'icon' => '💼', 'color' => '#059669', 'type' => 'income'],
            ['name' => 'Investimentos',          'icon' => '📈', 'color' => '#2563EB', 'type' => 'income'],
            ['name' => 'Freelance & Vendas',     'icon' => '💻', 'color' => '#7C3AED', 'type' => 'income'],
            ['name' => 'Subsídios & Apoios',     'icon' => '🏛️', 'color' => '#4B5563', 'type' => 'income'],
            ['name' => 'Rendas Recebidas',       'icon' => '🏘️', 'color' => '#0EA5E9', 'type' => 'income'],

            // Ambos
            ['name' => 'Transferências',         'icon' => '🔄', 'color' => '#6B7280', 'type' => 'both'],
            ['name' => 'Outros',                 'icon' => '📝', 'color' => '#9CA3AF', 'type' => 'both'],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Seed default categories for every existing real user
        User::all()->each(function (User $user) {
            self::seedForUser($user->id);
        });
    }

    /**
     * Seed default categories for a single user (called on registration too).
     */
    public static function seedForUser(int $userId): void
    {
        foreach (self::defaultCategories() as $cat) {
            Category::firstOrCreate(
                ['user_id' => $userId, 'name' => $cat['name']],
                [
                    'icon'  => $cat['icon'],
                    'color' => $cat['color'],
                    'type'  => $cat['type'],
                ]
            );
        }
    }
}
