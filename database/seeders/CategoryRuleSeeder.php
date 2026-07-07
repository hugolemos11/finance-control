<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryRule;
use App\Models\User;
use Illuminate\Database\Seeder;

class CategoryRuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'user@example.com')->first();
        if (!$user) {
            return;
        }

        $userId = $user->id;

        // Common Portuguese merchant rules
        $rules = [
            ['cat_name' => 'Supermercado', 'field' => 'description', 'operator' => 'contains', 'value' => 'Continente', 'priority' => 10],
            ['cat_name' => 'Supermercado', 'field' => 'description', 'operator' => 'contains', 'value' => 'Pingo Doce', 'priority' => 10],
            ['cat_name' => 'Supermercado', 'field' => 'description', 'operator' => 'contains', 'value' => 'Lidl', 'priority' => 10],
            ['cat_name' => 'Supermercado', 'field' => 'description', 'operator' => 'contains', 'value' => 'Auchan', 'priority' => 10],
            ['cat_name' => 'Supermercado', 'field' => 'description', 'operator' => 'contains', 'value' => 'Mercadona', 'priority' => 10],
            ['cat_name' => 'Supermercado', 'field' => 'description', 'operator' => 'contains', 'value' => 'Mini Preco', 'priority' => 10],
            
            ['cat_name' => 'Combustível', 'field' => 'description', 'operator' => 'contains', 'value' => 'Galp', 'priority' => 10],
            ['cat_name' => 'Combustível', 'field' => 'description', 'operator' => 'contains', 'value' => 'Repsol', 'priority' => 10],
            ['cat_name' => 'Combustível', 'field' => 'description', 'operator' => 'contains', 'value' => 'Prio', 'priority' => 10],
            ['cat_name' => 'Combustível', 'field' => 'description', 'operator' => 'contains', 'value' => 'Cepsa', 'priority' => 10],
            ['cat_name' => 'Combustível', 'field' => 'description', 'operator' => 'contains', 'value' => 'Shell', 'priority' => 10],

            ['cat_name' => 'Telecomunicações', 'field' => 'description', 'operator' => 'contains', 'value' => 'NOS COMUNIC', 'priority' => 10],
            ['cat_name' => 'Telecomunicações', 'field' => 'description', 'operator' => 'contains', 'value' => 'VODAFONE', 'priority' => 10],
            ['cat_name' => 'Telecomunicações', 'field' => 'description', 'operator' => 'contains', 'value' => 'TELECOM', 'priority' => 10],
            ['cat_name' => 'Telecomunicações', 'field' => 'description', 'operator' => 'contains', 'value' => 'MEO', 'priority' => 10],

            ['cat_name' => 'Electricidade', 'field' => 'description', 'operator' => 'contains', 'value' => 'EDP COMERCIAL', 'priority' => 15],
            ['cat_name' => 'Electricidade', 'field' => 'description', 'operator' => 'contains', 'value' => 'ENDESA', 'priority' => 10],
            ['cat_name' => 'Electricidade', 'field' => 'description', 'operator' => 'contains', 'value' => 'IBERDROLA', 'priority' => 10],

            ['cat_name' => 'Água', 'field' => 'description', 'operator' => 'contains', 'value' => 'EPAL', 'priority' => 10],
            ['cat_name' => 'Água', 'field' => 'description', 'operator' => 'contains', 'value' => 'SMAS', 'priority' => 10],

            ['cat_name' => 'Gás', 'field' => 'description', 'operator' => 'contains', 'value' => 'GOLDENERGY', 'priority' => 10],

            ['cat_name' => 'Assinaturas & Subs', 'field' => 'description', 'operator' => 'contains', 'value' => 'NETFLIX', 'priority' => 10],
            ['cat_name' => 'Assinaturas & Subs', 'field' => 'description', 'operator' => 'contains', 'value' => 'SPOTIFY', 'priority' => 10],
            ['cat_name' => 'Assinaturas & Subs', 'field' => 'description', 'operator' => 'contains', 'value' => 'DISNEYPLUS', 'priority' => 10],
            ['cat_name' => 'Assinaturas & Subs', 'field' => 'description', 'operator' => 'contains', 'value' => 'APPLE.COM/BILL', 'priority' => 5],

            ['cat_name' => 'Transportes Públicos', 'field' => 'description', 'operator' => 'contains', 'value' => 'METRO LISBOA', 'priority' => 10],
            ['cat_name' => 'Transportes Públicos', 'field' => 'description', 'operator' => 'contains', 'value' => 'CP COMBOIOS', 'priority' => 10],
            ['cat_name' => 'Transportes Públicos', 'field' => 'description', 'operator' => 'contains', 'value' => 'CARRIS', 'priority' => 10],
            ['cat_name' => 'Transportes Públicos', 'field' => 'description', 'operator' => 'contains', 'value' => 'UBER TRIP', 'priority' => 10],
            ['cat_name' => 'Transportes Públicos', 'field' => 'description', 'operator' => 'contains', 'value' => 'BOLT.EU', 'priority' => 10],

            ['cat_name' => 'Salário', 'field' => 'description', 'operator' => 'contains', 'value' => 'VENCIMENTO', 'priority' => 20],
            ['cat_name' => 'Salário', 'field' => 'description', 'operator' => 'contains', 'value' => 'SALARIO', 'priority' => 20],
            ['cat_name' => 'Salário', 'field' => 'description', 'operator' => 'contains', 'value' => 'TRANSFERENCIA RECEBIDA', 'priority' => 1],
        ];

        foreach ($rules as $r) {
            $category = Category::where('user_id', $userId)
                ->where('name', $r['cat_name'])
                ->first();

            if (!$category) {
                continue;
            }

            CategoryRule::updateOrCreate(
                [
                    'user_id' => $userId,
                    'category_id' => $category->id,
                    'field' => $r['field'],
                    'operator' => $r['operator'],
                    'value' => $r['value'],
                ],
                [
                    'priority' => $r['priority'],
                ]
            );
        }
    }
}
