<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $budgets = Budget::where('user_id', $userId)
            ->with('category')
            ->orderBy('id', 'desc')
            ->get();

        $categories = Category::where('user_id', $userId)->get();

        return view('budgets.index', [
            'budgets' => $budgets->map(fn($b) => [
                'id' => $b->id,
                'category_id' => $b->category_id,
                'category_name' => $b->category->name,
                'amount' => (float) $b->amount,
                'period' => $b->period,
                'start_date' => $b->start_date->format('Y-m-d'),
                'end_date' => $b->end_date?->format('Y-m-d'),
                'notify_at_percent' => $b->notify_at_percent,
            ]),
            'categories' => $categories->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'amount' => 'required|numeric|min:0.01',
            'period' => 'required|in:monthly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'notify_at_percent' => 'required|integer|between:10,100',
        ]);

        Budget::create(array_merge($validated, ['user_id' => $userId]));

        return redirect()->back()->with('success', 'Orçamento definido com sucesso.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $budget = Budget::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'period' => 'required|in:monthly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'notify_at_percent' => 'required|integer|between:10,100',
        ]);

        $budget->update($validated);

        return redirect()->back()->with('success', 'Orçamento atualizado com sucesso.');
    }
}
