<?php

namespace App\Http\Controllers;

use App\Models\Investment;
use App\Models\InvestmentTransaction;
use App\Services\InvestmentImportService;
use App\Services\StockPriceService;
use App\Jobs\SyncCoinbaseJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvestmentController extends Controller
{
    public function index(Request $request, StockPriceService $priceService): View
    {
        $userId = $request->user()->id;

        // Auto-sync market prices if any tracked asset has stale prices (> 6 hours old or never updated)
        $staleInvestments = Investment::where('user_id', $userId)
            ->whereNotNull('ticker')
            ->where('ticker', '!=', '')
            ->where('units', '>', 0)
            ->where(function ($q) {
                $q->whereNull('price_updated_at')
                  ->orWhere('price_updated_at', '<', now()->subHours(6));
            })
            ->get();

        if ($staleInvestments->isNotEmpty()) {
            foreach ($staleInvestments as $staleInv) {
                if (str_starts_with($staleInv->ticker, 'REV_FLEX_')) {
                    continue;
                }
                try {
                    $price = $priceService->getPrice($staleInv->ticker, $staleInv->type, $staleInv->currency);
                    if ($price > 0) {
                        $staleInv->update([
                            'current_price' => $price,
                            'price_updated_at' => now(),
                        ]);
                    }
                } catch (\Exception $e) {
                    // Ignore transient network errors to avoid blocking page load
                }
            }
        }

        $investments = Investment::where('user_id', $userId)
            ->with(['transactions' => fn($q) => $q->orderBy('transacted_at', 'desc')])
            ->get();

        $mappedInvestments = $investments->map(function ($inv) {
            $totalCost = (float) bcmul($inv->units, $inv->avg_buy_price, 4);
            $currentValue = (float) bcmul($inv->units, $inv->current_price ?? $inv->avg_buy_price, 4);
            $gainLoss = $currentValue - $totalCost;
            $gainLossPercent = $totalCost > 0 ? ($gainLoss / $totalCost) * 100 : 0.0;

            $hasLivePrice = !empty($inv->ticker) && !str_starts_with($inv->ticker, 'REV_FLEX_');
            $needsUpdate = false;
            $needsUpdateReason = '';
            $lastTx = $inv->transactions->first();
            $lastTxDate = $lastTx ? $lastTx->transacted_at : null;

            if ($inv->units > 0) {
                if ($inv->interest_rate > 0) {
                    // Interest-bearing/yield account (e.g. Revolut savings)
                    $hasTxThisMonth = $inv->transactions->contains(function ($tx) {
                        return $tx->transacted_at->format('Y-m') === now()->format('Y-m') 
                            && ($tx->type === 'dividend' || str_contains(strtolower($tx->notes ?? ''), 'juros') || str_contains(strtolower($tx->notes ?? ''), 'interest'));
                    });
                    if (!$hasTxThisMonth) {
                        $needsUpdate = true;
                        $needsUpdateReason = 'Lembre-se de registar os juros / rendimentos acumulados deste mês.';
                    }
                } elseif (!$hasLivePrice) {
                    // Only warn for manual assets without automatic live market pricing
                    $lastInteraction = $inv->price_updated_at ?? $lastTxDate ?? $inv->created_at;
                    if ($lastInteraction && $lastInteraction->diffInDays(now()) >= 30) {
                        $needsUpdate = true;
                        $needsUpdateReason = 'Ativo manual sem atualização de valor há mais de 30 dias.';
                    }
                }
            }

            return [
                'id' => $inv->id,
                'name' => $inv->name,
                'ticker' => $inv->ticker,
                'type' => $inv->type,
                'units' => (float) $inv->units,
                'avg_buy_price' => (float) $inv->avg_buy_price,
                'current_price' => (float) ($inv->current_price ?? $inv->avg_buy_price),
                'total_cost' => $totalCost,
                'current_value' => $currentValue,
                'gain_loss' => $gainLoss,
                'gain_loss_percent' => round($gainLossPercent, 2),
                'currency' => $inv->currency,
                'interest_rate' => $inv->interest_rate ? (float) $inv->interest_rate : null,
                'has_live_price' => $hasLivePrice,
                'price_updated_at' => $inv->price_updated_at ? $inv->price_updated_at->format('d/m/Y H:i') : null,
                'price_updated_at_humans' => $inv->price_updated_at ? $inv->price_updated_at->diffForHumans() : 'Nunca',
                'needs_update' => $needsUpdate,
                'needs_update_reason' => $needsUpdateReason,
                'transactions' => $inv->transactions->map(fn($t) => [
                    'id' => $t->id,
                    'type' => $t->type,
                    'units' => (float) $t->units,
                    'price' => (float) $t->price,
                    'fees' => (float) $t->fees,
                    'transacted_at' => $t->transacted_at->format('Y-m-d'),
                    'notes' => $t->notes,
                ]),
            ];
        });

        // Calculate chart data: Allocation by Asset (grouped to avoid duplicate ticker legends)
        $allocationByAsset = $mappedInvestments->filter(fn($i) => $i['units'] > 0)
            ->groupBy(fn($i) => $i['ticker'] ? $i['ticker'] : $i['name'])
            ->map(fn($group, $label) => [
                'label' => $label,
                'value' => (float) $group->sum('current_value'),
            ])->values()->all();

        // Calculate chart data: Allocation by Type (only types with total value > 0)
        $allocationByType = $mappedInvestments->filter(fn($i) => $i['units'] > 0)
            ->groupBy('type')
            ->map(fn($group, $type) => [
                'label' => match ($type) {
                    'stock' => 'Ações',
                    'etf' => 'ETFs',
                    'bond' => 'Obrigações',
                    'crypto' => 'Cripto',
                    'ppr' => 'PPRs',
                    default => 'Outros',
                },
                'value' => $group->sum('current_value'),
            ])->values()->all();

        // Calculate cost vs value comparison (grouped to avoid duplicate bars)
        $costVsValue = $mappedInvestments->filter(fn($i) => $i['units'] > 0)
            ->groupBy(fn($i) => $i['ticker'] ? $i['ticker'] : $i['name'])
            ->map(fn($group, $label) => [
                'label' => $label,
                'cost' => (float) $group->sum('total_cost'),
                'value' => (float) $group->sum('current_value'),
            ])->values()->all();

        $accounts = \App\Models\BankAccount::where('user_id', $userId)
            ->where('is_active', true)
            ->get();

        return view('investments.index', [
            'investments' => $mappedInvestments,
            'accounts' => $accounts,
            'charts' => [
                'allocation_by_asset' => $allocationByAsset,
                'allocation_by_type' => $allocationByType,
                'cost_vs_value' => $costVsValue,
            ]
        ]);
    }

    public function store(Request $request, StockPriceService $priceService): RedirectResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'ticker' => 'nullable|string|max:20',
            'type' => 'required|in:stock,etf,bond,crypto,ppr,other',
            'currency' => 'required|string|size:3',
            'units' => 'nullable|numeric|min:0',
            'avg_buy_price' => 'nullable|numeric|min:0',
            'current_price' => 'nullable|numeric|min:0',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        $interestRate = isset($validated['interest_rate']) && $validated['interest_rate'] !== '' 
            ? (float) $validated['interest_rate'] / 100 
            : null;

        $units = (float) ($validated['units'] ?? 0.000000);
        $avgBuyPrice = (float) ($validated['avg_buy_price'] ?? 0.0000);
        
        $ticker = $validated['ticker'] ?? null;
        if (isset($validated['current_price']) && $validated['current_price'] !== '') {
            $currentPrice = (float) $validated['current_price'];
        } elseif ($ticker) {
            $currentPrice = $priceService->getPrice($ticker, $validated['type'], $validated['currency']);
            if ($currentPrice <= 0) {
                $currentPrice = $avgBuyPrice;
            }
        } else {
            $currentPrice = $avgBuyPrice;
        }

        Investment::create(array_merge($validated, [
            'user_id' => $userId,
            'units' => $units,
            'avg_buy_price' => $avgBuyPrice,
            'current_price' => $currentPrice,
            'price_updated_at' => ($validated['current_price'] || $validated['avg_buy_price'] || $ticker) ? now() : null,
            'interest_rate' => $interestRate,
        ]));

        return redirect()->back()->with('success', 'Ativo de investimento criado com sucesso.');
    }

    public function addTransaction(Request $request, int $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $investment = Investment::where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|in:buy,sell,dividend',
            'units' => 'required|numeric|min:0.000001',
            'price' => 'required|numeric|min:0.0001',
            'fees' => 'required|numeric|min:0',
            'transacted_at' => 'required|date',
            'notes' => 'nullable|string',
            'create_bank_transaction' => 'nullable|boolean',
            'bank_account_id' => 'nullable|required_if:create_bank_transaction,1|exists:bank_accounts,id',
        ]);

        DB::transaction(function () use ($investment, $validated, $userId) {
            InvestmentTransaction::create([
                'user_id' => $userId,
                'investment_id' => $investment->id,
                'type' => $validated['type'],
                'units' => $validated['units'],
                'price' => $validated['price'],
                'fees' => $validated['fees'],
                'transacted_at' => $validated['transacted_at'],
                'notes' => $validated['notes'],
            ]);

            $type = $validated['type'];
            $txUnits = (float) $validated['units'];
            $txPrice = (float) $validated['price'];
            $txFees = (float) $validated['fees'];

            $currentUnits = (float) $investment->units;
            $currentAvgPrice = (float) $investment->avg_buy_price;

            $subtotal = bcmul($txUnits, $txPrice, 4);

            if ($type === 'buy') {
                $newUnits = $currentUnits + $txUnits;
                $currentCost = bcmul($currentUnits, $currentAvgPrice, 6);
                $additionalCost = bcadd(bcmul($txUnits, $txPrice, 6), $txFees, 6);
                $newTotalCost = bcadd($currentCost, $additionalCost, 6);

                $newAvgPrice = $newUnits > 0 ? bcdiv($newTotalCost, $newUnits, 4) : 0.0000;

                $investment->update([
                    'units' => $newUnits,
                    'avg_buy_price' => $newAvgPrice,
                    'current_price' => $txPrice,
                    'price_updated_at' => now(),
                ]);

                $bankAmount = -((float) bcadd($subtotal, $txFees, 4));
                $txType = 'expense';
                $desc = 'Compra de Investimento: ' . $investment->name;
            } elseif ($type === 'sell') {
                $newUnits = max($currentUnits - $txUnits, 0.000000);

                $investment->update([
                    'units' => $newUnits,
                    'avg_buy_price' => $newUnits > 0 ? $currentAvgPrice : 0.0000,
                    'current_price' => $txPrice,
                    'price_updated_at' => now(),
                ]);

                $bankAmount = (float) bcsub($subtotal, $txFees, 4);
                $txType = 'income';
                $desc = 'Venda de Investimento: ' . $investment->name;
            } else { // dividend
                $bankAmount = (float) bcsub($subtotal, $txFees, 4);
                $txType = 'income';
                $desc = 'Dividendo / Juros: ' . $investment->name;
            }

            if (!empty($validated['create_bank_transaction'])) {
                \App\Models\Transaction::create([
                    'user_id' => $userId,
                    'bank_account_id' => $validated['bank_account_id'],
                    'investment_id' => $investment->id,
                    'amount' => $bankAmount,
                    'currency' => $investment->currency,
                    'description' => $desc,
                    'booked_at' => $validated['transacted_at'],
                    'type' => $txType,
                    'is_reconciled' => true,
                    'notes' => $validated['notes'] ?? null,
                ]);
            }
        });

        return redirect()->back()->with('success', 'Transação de investimento registada com sucesso.');
    }

    public function importCsv(Request $request, InvestmentImportService $importer): RedirectResponse
    {
        $request->validate([
            'broker' => 'required|in:degiro,xtb,revolut,coinbase',
            'csv_file' => 'required|file|max:10240|extensions:csv,txt,xlsx,xls',
        ], [
            'csv_file.required' => 'Por favor selecione o ficheiro de extrato a importar.',
            'csv_file.extensions' => 'O ficheiro deve ser do tipo .csv, .xlsx, .xls ou .txt.',
            'csv_file.max' => 'O ficheiro não pode ter mais de 10 MB.',
        ]);

        $file = $request->file('csv_file');
        $filePath = $file->getRealPath();

        try {
            $summary = $importer->import($filePath, $request->user()->id, $request->broker);

            if ($summary['total'] === 0) {
                return redirect()->back()->with('warning', 'O ficheiro foi lido, mas não continha transações válidas. Certifique-se de que exportou a aba correta com dados (ex.: na XTB, certifique-se de selecionar "Posições Abertas" ou "Histórico de Ordens" com o intervalo de datas pretendido).');
            }

            if ($summary['imported'] === 0 && $summary['skipped'] > 0) {
                return redirect()->back()->with('warning', "Todas as transações do ficheiro ({$summary['skipped']}) já se encontravam registadas na sua carteira e foram ignoradas.");
            }

            $msg = "Importação concluída com sucesso! {$summary['imported']} transação(ões) registada(s).";
            if ($summary['skipped'] > 0) {
                $msg .= " ({$summary['skipped']} ignorada(s) por duplicação).";
            }

            return redirect()->back()->with('success', $msg);
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['csv_file' => 'Erro ao importar ficheiro: ' . $e->getMessage()]);
        }
    }

    public function syncCoinbase(Request $request): RedirectResponse
    {
        try {
            SyncCoinbaseJob::dispatch($request->user()->id);
            return redirect()->back()->with('success', 'A sincronização com a Coinbase foi iniciada em segundo plano.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['coinbase' => 'Erro ao iniciar sincronização: ' . $e->getMessage()]);
        }
    }

    public function update(Request $request, Investment $investment): RedirectResponse
    {
        if ($investment->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'ticker' => 'nullable|string|max:20',
            'type' => 'required|in:stock,etf,bond,crypto,ppr,other',
            'currency' => 'required|string|size:3',
            'units' => 'required|numeric|min:0',
            'avg_buy_price' => 'required|numeric|min:0',
            'current_price' => 'required|numeric|min:0',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        $interestRate = isset($validated['interest_rate']) && $validated['interest_rate'] !== '' 
            ? (float) $validated['interest_rate'] / 100 
            : null;

        $investment->update(array_merge($validated, [
            'interest_rate' => $interestRate,
            'price_updated_at' => now(),
        ]));

        return redirect()->back()->with('success', 'Ativo de investimento atualizado com sucesso.');
    }

    public function destroy(Investment $investment): RedirectResponse
    {
        if ($investment->user_id !== auth()->id()) {
            abort(403);
        }

        $investment->delete();

        return redirect()->back()->with('success', 'Ativo de investimento removido com sucesso.');
    }

    public function syncPrices(Request $request, StockPriceService $priceService): RedirectResponse
    {
        $userId = $request->user()->id;
        $investments = Investment::where('user_id', $userId)
            ->whereNotNull('ticker')
            ->where('ticker', '!=', '')
            ->get();

        $updatedCount = 0;
        foreach ($investments as $investment) {
            // Ignore Revolut tickers (they are savings accounts with static 1.00 value)
            if (str_starts_with($investment->ticker, 'REV_FLEX_')) {
                continue;
            }

            $price = $priceService->getPrice($investment->ticker, $investment->type, $investment->currency);
            if ($price > 0) {
                $investment->update([
                    'current_price' => $price,
                    'price_updated_at' => now(),
                ]);
                $updatedCount++;
            }
        }

        return redirect()->back()->with('success', "Cotações atualizadas com sucesso para {$updatedCount} ativos.");
    }
}
