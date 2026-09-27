<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\NordigenConnection;
use App\Services\CsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BankAccountController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $accounts = BankAccount::where('user_id', $userId)->get();
        $connections = NordigenConnection::where('user_id', $userId)->get();

        return view('accounts.index', [
            'accounts' => $accounts->map(fn($acc) => [
                'id'                 => $acc->id,
                'name'               => $acc->name,
                'bank_name'          => $acc->bank_name ?? ($acc->is_manual ? 'Manual' : '—'),
                'iban'               => $acc->iban,
                'balance'            => (float) $acc->balance,
                'currency'           => $acc->currency,
                'balance_updated_at' => $acc->balance_updated_at?->format('Y-m-d H:i') ?? 'Nunca',
                'is_active'          => $acc->is_active,
                'is_manual'          => $acc->is_manual,
                'type'               => $acc->type ?? 'checking',
                'type_label'         => $acc->typeLabel(),
                // Savings interest data
                'interest_rate'      => $acc->interest_rate,
                'start_date'         => $acc->start_date?->format('Y-m-d'),
                'start_date_label'   => $acc->start_date?->format('d/m/Y'),
                'maturity_date'      => $acc->maturity_date?->format('Y-m-d'),
                'maturity_date_label'=> $acc->maturity_date?->format('d/m/Y'),
                'days_elapsed'       => $acc->type === 'savings' ? $acc->daysElapsed() : null,
                'days_to_maturity'   => $acc->type === 'savings' ? $acc->daysToMaturity() : null,
                'total_days'         => $acc->type === 'savings' ? $acc->totalDays() : null,
                'earned_gross'       => $acc->type === 'savings' ? $acc->earnedGross() : null,
                'earned_net'         => $acc->type === 'savings' ? $acc->earnedNet() : null,
                'projected_gross'    => $acc->type === 'savings' ? $acc->projectedGross() : null,
                'projected_net'      => $acc->type === 'savings' ? $acc->projectedNet() : null,
                'total_gross'        => $acc->type === 'savings' ? $acc->totalGross() : null,
                'total_net'          => $acc->type === 'savings' ? $acc->totalNet() : null,
            ]),
            'connections' => $connections->map(fn($conn) => [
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
    public function store(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'type'          => 'required|in:checking,savings,wallet',
            'balance'       => 'required|numeric',
            'currency'      => 'required|string|size:3',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'start_date'    => 'nullable|date',
            'maturity_date' => 'nullable|date|after:today',
        ]);

        BankAccount::create(array_merge($validated, [
            'user_id'   => $userId,
            'is_manual' => true,
            'is_active' => true,
            'balance_updated_at' => now(),
        ]));

        return redirect()->back()->with('success', 'Conta criada com sucesso.');
    }

    /**
     * Update a manual account's balance or name.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $account = BankAccount::where('user_id', $userId)->where('is_manual', true)->findOrFail($id);

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'balance'       => 'required|numeric',
            'type'          => 'required|in:checking,savings,wallet',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'start_date'    => 'nullable|date',
            'maturity_date' => 'nullable|date',
        ]);

        $account->update(array_merge($validated, [
            'balance_updated_at' => now(),
        ]));

        return redirect()->back()->with('success', 'Conta atualizada com sucesso.');
    }

    /**
     * Import bank transactions from an uploaded CSV statement.
     */
    public function importCsv(Request $request, int $id, CsvImportService $importer): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|max:10240|extensions:csv,txt',
        ], [
            'file.required' => 'Por favor selecione o ficheiro de extrato.',
            'file.extensions' => 'O ficheiro deve ser do tipo .csv ou .txt.',
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();

        try {
            $summary = $importer->import($path, $id, $request->user()->id);

            return redirect()->back()->with('success', "Importação concluída ({$summary['format']}): {$summary['imported']} transações importadas, {$summary['skipped']} duplicados ignorados.");
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['file' => 'Falha ao importar CSV: ' . $e->getMessage()]);
        }
    }

    /**
     * Delete a bank account (manual or bank-linked).
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $account = BankAccount::where('user_id', $userId)->findOrFail($id);

        $account->delete();

        return redirect()->route('accounts.index')->with('success', 'Conta eliminada com sucesso.');
    }
}
