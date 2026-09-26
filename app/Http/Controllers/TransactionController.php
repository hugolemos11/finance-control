<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Category;
use App\Models\CategoryRule;
use App\Models\Transaction;
use App\Services\CategoryAutoAssignService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $query = Transaction::where('user_id', $userId)
            ->with(['bankAccount', 'category', 'debt', 'investment']);

        if ($request->filled('date_from')) {
            $query->where('booked_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('booked_at', '<=', $request->date_to);
        }
        if ($request->filled('category_id')) {
            if ($request->category_id === 'null') {
                $query->whereNull('category_id');
            } else {
                $query->where('category_id', $request->category_id);
            }
        }
        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', $request->bank_account_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('approval_status')) {
            if ($request->approval_status === 'pending') {
                $query->where('is_reconciled', false);
            } elseif ($request->approval_status === 'approved') {
                $query->where('is_reconciled', true);
            }
        }
        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', $search)
                    ->orWhere('merchant_name', 'like', $search)
                    ->orWhere('notes', 'like', $search);
            });
        }

        $transactions = $query->orderBy('booked_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $accounts = BankAccount::where('user_id', $userId)->get();
        $categories = Category::where('user_id', $userId)->get();

        return view('transactions.index', [
            'transactions' => $transactions,
            'filters' => $request->only(['date_from', 'date_to', 'category_id', 'bank_account_id', 'type', 'search']),
            'accounts' => $accounts->map(fn($acc) => [
                'id' => $acc->id,
                'name' => $acc->name,
                'balance' => (float) $acc->balance,
            ]),
            'categories' => $categories->map(fn($cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'icon' => $cat->icon,
                'color' => $cat->color,
                'type' => $cat->type,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'category_id' => 'nullable|exists:categories,id',
            'amount' => 'required|numeric',
            'description' => 'required|string|max:255',
            'merchant_name' => 'nullable|string|max:255',
            'booked_at' => 'required|date',
            'type' => 'required|in:income,expense,transfer',
            'notes' => 'nullable|string',
        ]);

        $account = BankAccount::where('user_id', $userId)->findOrFail($validated['bank_account_id']);

        if ($validated['type'] === 'expense') {
            $validated['amount'] = -abs((float) $validated['amount']);
        } elseif ($validated['type'] === 'income') {
            $validated['amount'] = abs((float) $validated['amount']);
        }

        $transaction = Transaction::create(array_merge($validated, [
            'user_id' => $userId,
            'currency' => $account->currency,
            'is_reconciled' => false,
        ]));

        // Auto-assign category if none was provided
        if (!$transaction->category_id) {
            app(CategoryAutoAssignService::class)->assign($transaction);
        }

        return redirect()->back()->with('success', 'Transação criada com sucesso.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $transaction = Transaction::where('user_id', $userId)->findOrFail($id);

        $oldCategoryId = $transaction->category_id;

        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'amount' => 'required|numeric',
            'description' => 'required|string|max:255',
            'merchant_name' => 'nullable|string|max:255',
            'booked_at' => 'required|date',
            'type' => 'required|in:income,expense,transfer',
            'notes' => 'nullable|string',
        ]);

        if ($validated['type'] === 'expense') {
            $validated['amount'] = -abs((float) $validated['amount']);
        } elseif ($validated['type'] === 'income') {
            $validated['amount'] = abs((float) $validated['amount']);
        }

        $transaction->update($validated);
        $transaction->refresh();

        // Suggest creating a rule if a new category was assigned
        $newCategoryId = $validated['category_id'] ?? null;
        if ($newCategoryId && $newCategoryId !== $oldCategoryId) {
            $this->maybeSuggestRule($transaction);
        }

        return redirect()->back()->with('success', 'Transação atualizada com sucesso.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $transaction = Transaction::where('user_id', $userId)->findOrFail($id);

        $transaction->delete();

        return redirect()->back()->with('success', 'Transação apagada com sucesso.');
    }

    /**
     * Categorize a transaction inline.
     * After saving, suggests creating an auto-rule if the merchant is identifiable.
     */
    public function categorise(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $transaction = Transaction::where('user_id', $userId)->with('category')->findOrFail($id);

        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
        ]);

        $transaction->update(['category_id' => $validated['category_id']]);
        $transaction->refresh()->load('category');

        // Suggest creating an auto-rule based on merchant/description keyword
        if ($validated['category_id']) {
            $this->maybeSuggestRule($transaction);
        }

        return redirect()->back()->with('success', 'Categoria atualizada.');
    }

    /**
     * Suggest creating a CategoryRule only if:
     *  - we have a usable keyword (merchant or first word of description)
     *  - no rule already exists for that keyword (case-insensitive)
     */
    private function maybeSuggestRule(Transaction $transaction): void
    {
        $keyword = trim($transaction->merchant_name ?? strtok($transaction->description, ' '));

        if (!$keyword || strlen($keyword) < 3) {
            return;
        }

        $keywordLower = strtolower($keyword);

        // Check if a rule already covers this keyword
        $alreadyExists = CategoryRule::where('user_id', $transaction->user_id)
            ->where('field', 'description')
            ->where('operator', 'contains')
            ->whereRaw('LOWER(value) = ?', [$keywordLower])
            ->exists();

        if ($alreadyExists) {
            return; // Already covered — no suggestion needed
        }

        $transaction->loadMissing('category');

        session()->flash('suggest_rule', [
            'keyword'       => $keyword,
            'category_id'   => $transaction->category_id,
            'category_name' => $transaction->category?->name ?? '',
            'category_icon' => $transaction->category?->icon ?? '',
        ]);
    }

    /**
     * Approve a pending bank transaction.
     */
    public function approve(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $transaction = Transaction::where('user_id', $userId)->findOrFail($id);

        $transaction->update(['is_reconciled' => true]);

        return redirect()->back()->with('success', 'Transação aprovada com sucesso.');
    }

    /**
     * Approve all pending bank transactions.
     */
    public function approveAll(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;
        $query = Transaction::where('user_id', $userId)->where('is_reconciled', false);

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', $request->bank_account_id);
        }

        $count = $query->update(['is_reconciled' => true]);

        return redirect()->back()->with('success', "{$count} transações foram aprovadas com sucesso.");
    }
}
