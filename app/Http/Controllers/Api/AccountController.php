<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BankAccountResource;
use App\Jobs\SyncBankAccountJob;
use App\Models\BankAccount;
use App\Models\NordigenConnection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        return response()->json([
            'accounts' => BankAccountResource::collection(
                BankAccount::where('user_id', $userId)->get()
            )->resolve($request),
            'connections' => NordigenConnection::where('user_id', $userId)->get()->map(fn($conn) => [
                'id' => $conn->id,
                'institution_name' => $conn->institution_name,
                'status' => $conn->status,
                'linked_at' => $conn->linked_at?->format('Y-m-d H:i') ?? 'Pendente',
                'token_expires_at' => $conn->token_expires_at?->format('Y-m-d H:i') ?? 'N/A',
            ]),
        ]);
    }

    /**
     * Create a manual bank account (no Open Banking).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:checking,savings,wallet',
            'balance' => 'required|numeric',
            'currency' => 'required|string|size:3',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'start_date' => 'nullable|date',
            'maturity_date' => 'nullable|date|after:today',
        ]);

        $account = BankAccount::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'is_manual' => true,
            'is_active' => true,
            'balance_updated_at' => now(),
        ]));

        return (new BankAccountResource($account->refresh()))->response()->setStatusCode(201);
    }

    /**
     * Update a manual account's balance or name.
     */
    public function update(Request $request, int $id): BankAccountResource
    {
        $account = BankAccount::where('user_id', $request->user()->id)
            ->where('is_manual', true)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'balance' => 'required|numeric',
            'type' => 'required|in:checking,savings,wallet',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'start_date' => 'nullable|date',
            'maturity_date' => 'nullable|date',
        ]);

        $account->update(array_merge($validated, ['balance_updated_at' => now()]));

        return new BankAccountResource($account->refresh());
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        BankAccount::where('user_id', $request->user()->id)->findOrFail($id)->delete();

        return response()->json(['message' => 'Conta eliminada com sucesso.']);
    }

    /**
     * Sync a bank-linked account now. Manual accounts have nothing to sync.
     */
    public function sync(Request $request, int $id): JsonResponse
    {
        $account = BankAccount::where('user_id', $request->user()->id)->findOrFail($id);

        if ($account->is_manual || !$account->nordigen_account_id) {
            return response()->json(['message' => 'Esta conta é manual e não tem ligação ao banco.'], 422);
        }

        try {
            SyncBankAccountJob::dispatchSync($account);
        } catch (\Throwable $e) {
            Log::error("API sync failed for account {$account->id}: " . $e->getMessage());

            // The bank consent (Enable Banking session) expired: it can only be renewed through
            // the web flow, which needs the bank's strong authentication.
            if (str_contains($e->getMessage(), 'CLOSED_SESSION')) {
                return response()->json([
                    'code' => 'bank_session_closed',
                    'message' => 'A sessão com o banco expirou. Volta a ligar o banco no site para voltar a sincronizar.',
                ], 409);
            }

            return response()->json([
                'code' => 'sync_failed',
                'message' => 'Não foi possível sincronizar esta conta. Tenta novamente mais tarde.',
            ], 502);
        }

        return response()->json([
            'message' => "A conta {$account->name} foi sincronizada com sucesso!",
            'account' => (new BankAccountResource($account->refresh()))->resolve($request),
        ]);
    }
}
