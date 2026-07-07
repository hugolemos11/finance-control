<?php

namespace App\Http\Controllers;

use App\Jobs\SyncBankAccountJob;
use App\Models\BankAccount;
use App\Models\NordigenConnection;
use App\Services\EnableBankingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NordigenController extends Controller
{
    /**
     * Start bank authorization process.
     */
    public function initiateLink(Request $request, EnableBankingService $eb): RedirectResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'institution_id' => 'required|string',
            'institution_name' => 'nullable|string',
        ]);

        $institutionName = $validated['institution_name'] ?? $validated['institution_id'];
        $redirectUrl = url('/accounts/callback');
        $state = uniqid('state_', true);

        try {
            // Create institution connection link
            $res = $eb->startAuthorization($validated['institution_id'], 'PT', $redirectUrl, $state);

            // Save pending connection
            NordigenConnection::create([
                'user_id' => $userId,
                'requisition_id' => $state,
                'institution_id' => $validated['institution_id'],
                'institution_name' => $institutionName,
                'status' => 'pending',
                'access_token' => '',
                'refresh_token' => null,
                'token_expires_at' => Carbon::now()->addDays(90),
            ]);

            // Redirect user to bank auth page (external URL)
            return redirect()->away($res['url']);

        } catch (\Exception $e) {
            Log::error("Enable Banking Link initiation failed: " . $e->getMessage());
            return redirect()->back()->withErrors(['connection' => 'Não foi possível ligar ao banco: ' . $e->getMessage()]);
        }
    }

    /**
     * Callback handler when bank redirects user back to app.
     */
    public function callback(Request $request, EnableBankingService $eb): RedirectResponse
    {
        $code = $request->query('code') ?? $request->query('amp;code');
        $state = $request->query('state') ?? $request->query('amp;state');
        $user = $request->user();
        $userId = $user ? $user->id : null;

        \Log::info("REQUEST DA CALLBACK: code={$code}, state={$state}, user=" . ($userId ?? 'guest'));

        if (!$code || !$state) {
            return redirect()->route('accounts.index')->withErrors(['connection' => 'Callback inválido: referência em falta.']);
        }

        // Find connection by secure state token (requisition_id)
        $connection = NordigenConnection::where('requisition_id', $state)->first();

        if (!$connection) {
            return redirect()->route('accounts.index')->withErrors(['connection' => 'Ligação bancária não encontrada no sistema.']);
        }

        // Automatically restore session if lost during the cross-site redirect
        if (!$user) {
            $user = \App\Models\User::find($connection->user_id);
            if ($user) {
                auth()->login($user);
                $userId = $user->id;
            }
        }

        if (!$userId) {
            return redirect()->route('login')->withErrors(['connection' => 'Sessão expirada. Por favor, inicie sessão novamente.']);
        }

        try {
            // Exchange code for session
            $sessionData = $eb->exchangeCodeForSession($code);
            $sessionId = $sessionData['session_id'] ?? null;
            $accounts = $sessionData['accounts'] ?? [];

            if (!$sessionId || empty($accounts)) {
                $connection->update(['status' => 'expired']);
                return redirect()->route('accounts.index')->withErrors(['connection' => 'Nenhuma conta bancária foi associada pelo utilizador.']);
            }

            // Save session details
            $connection->update([
                'access_token' => $sessionId,
                'status' => 'linked',
                'linked_at' => Carbon::now(),
            ]);

            $syncedAccounts = [];

            foreach ($accounts as $acc) {
                $accId = $acc['uid'] ?? null;
                if (!$accId)
                    continue;

                $iban = $acc['account_id']['iban'] ?? $acc['account_id']['identification'] ?? $acc['iban'] ?? null;
                $currency = $acc['currency'] ?? 'EUR';

                // Name fallback chain: name → owner_name → IBAN suffix → institution name
                $displayName = $acc['name']
                    ?? $acc['owner_name']
                    ?? $acc['ownerName']
                    ?? $acc['account_id']['owner_name']
                    ?? null;

                if (!$displayName && $iban) {
                    $displayName = $connection->institution_name . ' ···' . substr($iban, -4);
                }
                $displayName = $displayName ?? $connection->institution_name;

                // Create or update bank account record
                $account = BankAccount::updateOrCreate([
                    'user_id' => $userId,
                    'nordigen_account_id' => $accId,
                ], [
                    'nordigen_requisition_id' => $connection->requisition_id,
                    'name' => $displayName,
                    'iban' => $iban,
                    'bank_name' => $connection->institution_name,
                    'currency' => $currency,
                    'is_active' => true,
                ]);

                // Kick off initial sync immediately
                SyncBankAccountJob::dispatch($account);

                $syncedAccounts[] = $account;
            }

            return redirect()->route('accounts.index')->with('success', 'Ligação bancária efetuada com sucesso! As suas contas estão a ser sincronizadas.');

        } catch (\Exception $e) {
            Log::error("Enable Banking Callback processing failed: " . $e->getMessage());
            $connection->update(['status' => 'error']);
            return redirect()->route('accounts.index')->withErrors(['connection' => 'Erro ao associar contas: ' . $e->getMessage()]);
        }
    }

    /**
     * Return list of supported banks for a given country (JSON, for the modal dropdown).
     */
    public function getBanks(Request $request, EnableBankingService $eb): \Illuminate\Http\JsonResponse
    {
        $country = strtoupper($request->query('country', 'PT'));

        try {
            $banks = $eb->getBanks($country);

            // Normalise to only the fields the frontend needs
            $list = collect($banks)
                ->map(fn($b) => [
                    'name' => $b['name'] ?? '',
                    'country' => $b['country'] ?? $country,
                    'logo' => $b['logo'] ?? null,
                ])
                ->filter(fn($b) => $b['name'] !== '')
                ->sortBy('name')
                ->values();

            return response()->json($list);
        } catch (\Exception $e) {
            Log::error('Enable Banking getBanks failed: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Manually trigger account sync.
     */
    public function syncAccount(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $account = BankAccount::where('user_id', $userId)->findOrFail($id);
        \Log::info("SINCRONIZAR CONTA: {$account}");
        SyncBankAccountJob::dispatch($account);

        return redirect()->back()->with('success', "A sincronização da conta {$account->name} foi iniciada em segundo plano.");
    }
}
