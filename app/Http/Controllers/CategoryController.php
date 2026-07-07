<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CategoryRule;
use App\Services\CategoryAutoAssignService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $categories = Category::where('user_id', $userId)
            ->with(['parent', 'rules'])
            ->orderBy('name')
            ->get();

        $rules = CategoryRule::where('user_id', $userId)
            ->with('category')
            ->orderBy('priority', 'desc')
            ->get();

        return view('categories.index', [
            'categories' => $categories->map(fn($c) => [
                'id' => $c->id,
                'parent_id' => $c->parent_id,
                'parent_name' => $c->parent->name ?? null,
                'name' => $c->name,
                'icon' => $c->icon,
                'color' => $c->color,
                'type' => $c->type,
            ]),
            'rules' => $rules->map(fn($r) => [
                'id' => $r->id,
                'category_id' => $r->category_id,
                'category_name' => $r->category->name ?? '—',
                'category_icon' => $r->category->icon ?? '',
                'field' => $r->field,
                'operator' => $r->operator,
                'value' => $r->value,
                'priority' => $r->priority,
            ]),
            'built_in_rules' => CategoryAutoAssignService::BUILT_IN_RULES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:20',
            'type' => 'required|in:income,expense,both',
        ]);

        Category::create(array_merge($validated, ['user_id' => $userId]));

        return redirect()->back()->with('success', 'Categoria criada com sucesso.');
    }

    /**
     * Create a new auto-categorization rule.
     */
    public function storeRule(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'field'       => 'required|in:description,merchant_name',
            'operator'    => 'required|in:contains,starts_with,equals',
            'value'       => 'required|string|max:255',
            'priority'    => 'nullable|integer|min:0|max:100',
        ]);

        // Ensure the category belongs to this user
        Category::where('user_id', $userId)->findOrFail($validated['category_id']);

        CategoryRule::create(array_merge($validated, [
            'user_id'  => $userId,
            'priority' => $validated['priority'] ?? 0,
        ]));

        return redirect()->back()->with('success', 'Regra criada com sucesso.');
    }

    /**
     * Delete an auto-categorization rule.
     */
    public function destroyRule(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $rule = CategoryRule::where('user_id', $userId)->findOrFail($id);
        $rule->delete();

        return redirect()->back()->with('success', 'Regra eliminada.');
    }

    /**
     * Populate predefined categorization rules for well-known merchants.
     */
    public function populateDefaults(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;
        $created = 0;

        foreach (CategoryAutoAssignService::BUILT_IN_RULES as $keyword => $categoryName) {
            $category = Category::where('user_id', $userId)
                ->whereRaw('LOWER(name) = ?', [strtolower($categoryName)])
                ->first();

            if (!$category) {
                continue;
            }

            // Check if an equivalent rule already exists
            $exists = CategoryRule::where('user_id', $userId)
                ->where('category_id', $category->id)
                ->where('operator', 'contains')
                ->whereRaw('LOWER(value) = ?', [strtolower($keyword)])
                ->exists();

            if (!$exists) {
                CategoryRule::create([
                    'user_id'     => $userId,
                    'category_id' => $category->id,
                    'field'       => 'description',
                    'operator'    => 'contains',
                    'value'       => $keyword,
                    'priority'    => 10,
                ]);
                $created++;
            }
        }

        return redirect()->back()->with('success', "{$created} regras predefinidas adicionadas.");
    }
}
