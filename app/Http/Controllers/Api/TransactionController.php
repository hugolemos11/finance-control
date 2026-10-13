<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\BankAccount;
use App\Models\Transaction;
use App\Services\CategoryAutoAssignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    private const RELATIONS = ['bankAccount', 'category', 'debt', 'investment'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'type' => 'nullable|in:income,expense,transfer',
            'approval_status' => 'nullable|in:pending,approved',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Transaction::where('user_id', $request->user()->id)
            ->with(self::RELATIONS);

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
        if ($request->input('approval_status') === 'pending') {
            $query->where('is_reconciled', false);
        } elseif ($request->input('approval_status') === 'approved') {
            $query->where('is_reconciled', true);
        }
        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', $search)
                    ->orWhere('merchant_name', 'like', $search)
                    ->orWhere('notes', 'like', $search);
            });
        }

        return TransactionResource::collection(
            $query->orderBy('booked_at', 'desc')
                ->orderBy('id', 'desc')
                ->paginate((int) $request->input('per_page', 20))
                ->withQueryString()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'bank_account_id' => ['required', Rule::exists('bank_accounts', 'id')->where('user_id', $userId)],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('user_id', $userId)],
            'amount' => 'required|numeric',
            'description' => 'required|string|max:255',
            'merchant_name' => 'nullable|string|max:255',
            'booked_at' => 'required|date',
            'type' => 'required|in:income,expense,transfer',
            'notes' => 'nullable|string',
        ]);

        $account = BankAccount::where('user_id', $userId)->findOrFail($validated['bank_account_id']);
        $validated['amount'] = $this->signedAmount($validated['type'], $validated['amount']);

        $transaction = Transaction::create(array_merge($validated, [
            'user_id' => $userId,
            'currency' => $account->currency,
            'is_reconciled' => false,
        ]));

        // Auto-assign category if none was provided
        if (!$transaction->category_id) {
            app(CategoryAutoAssignService::class)->assign($transaction);
        }

        return (new TransactionResource($transaction->refresh()->load(self::RELATIONS)))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, int $id): TransactionResource
    {
        $userId = $request->user()->id;
        $transaction = Transaction::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('user_id', $userId)],
            'amount' => 'required|numeric',
            'description' => 'required|string|max:255',
            'merchant_name' => 'nullable|string|max:255',
            'booked_at' => 'required|date',
            'type' => 'required|in:income,expense,transfer',
            'notes' => 'nullable|string',
        ]);

        $validated['amount'] = $this->signedAmount($validated['type'], $validated['amount']);

        $transaction->update($validated);

        return new TransactionResource($transaction->refresh()->load(self::RELATIONS));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        Transaction::where('user_id', $request->user()->id)->findOrFail($id)->delete();

        return response()->json(['message' => 'Transação apagada com sucesso.']);
    }

    public function categorise(Request $request, int $id): TransactionResource
    {
        $userId = $request->user()->id;
        $transaction = Transaction::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('user_id', $userId)],
        ]);

        $transaction->update(['category_id' => $validated['category_id']]);

        return new TransactionResource($transaction->refresh()->load(self::RELATIONS));
    }

    public function approve(Request $request, int $id): TransactionResource
    {
        $transaction = Transaction::where('user_id', $request->user()->id)->findOrFail($id);
        $transaction->update(['is_reconciled' => true]);

        return new TransactionResource($transaction->refresh()->load(self::RELATIONS));
    }

    public function approveAll(Request $request): JsonResponse
    {
        $query = Transaction::where('user_id', $request->user()->id)->where('is_reconciled', false);

        if ($request->filled('bank_account_id')) {
            $query->where('bank_account_id', $request->bank_account_id);
        }

        return response()->json(['approved' => $query->update(['is_reconciled' => true])]);
    }

    /** Expenses are stored negative, income positive; transfers keep the sign sent. */
    private function signedAmount(string $type, float|int|string $amount): float
    {
        return match ($type) {
            'expense' => -abs((float) $amount),
            'income' => abs((float) $amount),
            default => (float) $amount,
        };
    }
}
