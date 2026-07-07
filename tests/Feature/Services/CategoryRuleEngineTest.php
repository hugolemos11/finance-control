<?php

namespace Tests\Feature\Services;

use App\Models\Category;
use App\Models\CategoryRule;
use App\Models\User;
use App\Services\CategoryRuleEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CategoryRuleEngineTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Category $supermarket;
    protected Category $fuel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        
        $this->supermarket = Category::create([
            'user_id' => $this->user->id,
            'name' => 'Supermercado',
            'icon' => '🛒',
            'color' => '#10B981',
            'type' => 'expense'
        ]);

        $this->fuel = Category::create([
            'user_id' => $this->user->id,
            'name' => 'Combustível',
            'icon' => '⛽',
            'color' => '#EF4444',
            'type' => 'expense'
        ]);
    }

    public function test_classify_matches_contains_operator(): void
    {
        CategoryRule::create([
            'user_id' => $this->user->id,
            'category_id' => $this->supermarket->id,
            'field' => 'description',
            'operator' => 'contains',
            'value' => 'Continente',
            'priority' => 10,
        ]);

        $tx = ['description' => 'COMPRA CONTINENTE LISBOA'];
        $result = CategoryRuleEngine::classify($tx, $this->user->id);

        $this->assertEquals($this->supermarket->id, $result);
    }

    public function test_classify_matches_starts_with_operator(): void
    {
        CategoryRule::create([
            'user_id' => $this->user->id,
            'category_id' => $this->fuel->id,
            'field' => 'description',
            'operator' => 'starts_with',
            'value' => 'GALP',
            'priority' => 10,
        ]);

        // Matches GALP LISBOA
        $tx1 = ['description' => 'GALP LISBOA'];
        $result1 = CategoryRuleEngine::classify($tx1, $this->user->id);
        $this->assertEquals($this->fuel->id, $result1);

        // Does not match COMPRA GALP (since it doesn't start with GALP)
        $tx2 = ['description' => 'COMPRA GALP'];
        $result2 = CategoryRuleEngine::classify($tx2, $this->user->id);
        $this->assertNull($result2);
    }

    public function test_classify_matches_equals_operator(): void
    {
        CategoryRule::create([
            'user_id' => $this->user->id,
            'category_id' => $this->supermarket->id,
            'field' => 'description',
            'operator' => 'equals',
            'value' => 'LIDL',
            'priority' => 10,
        ]);

        // Exact match
        $tx1 = ['description' => 'LIDL'];
        $result1 = CategoryRuleEngine::classify($tx1, $this->user->id);
        $this->assertEquals($this->supermarket->id, $result1);

        // Substring does not match equals
        $tx2 = ['description' => 'LIDL LISBOA'];
        $result2 = CategoryRuleEngine::classify($tx2, $this->user->id);
        $this->assertNull($result2);
    }

    public function test_classify_obeys_rule_priority_ordering(): void
    {
        // Low priority rule matching "Continente" -> Supermarket
        CategoryRule::create([
            'user_id' => $this->user->id,
            'category_id' => $this->supermarket->id,
            'field' => 'description',
            'operator' => 'contains',
            'value' => 'Continente',
            'priority' => 5,
        ]);

        // High priority rule matching "Continente Bom Dia" -> Fuel (dummy exception test)
        CategoryRule::create([
            'user_id' => $this->user->id,
            'category_id' => $this->fuel->id,
            'field' => 'description',
            'operator' => 'contains',
            'value' => 'Bom Dia',
            'priority' => 100,
        ]);

        $tx = ['description' => 'CONTINENTE BOM DIA LISBOA'];
        $result = CategoryRuleEngine::classify($tx, $this->user->id);

        // Should match the high priority (100) rule -> Fuel
        $this->assertEquals($this->fuel->id, $result);
    }

    public function test_clear_cache_clears_rules_from_redis(): void
    {
        CategoryRule::create([
            'user_id' => $this->user->id,
            'category_id' => $this->supermarket->id,
            'field' => 'description',
            'operator' => 'contains',
            'value' => 'Continente',
            'priority' => 10,
        ]);

        // Populate cache
        CategoryRuleEngine::classify(['description' => 'Continente'], $this->user->id);
        $this->assertTrue(Cache::has("user_rules_{$this->user->id}"));

        // Clear cache
        CategoryRuleEngine::clearCache($this->user->id);
        $this->assertFalse(Cache::has("user_rules_{$this->user->id}"));
    }
}
