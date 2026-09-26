<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\Debt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DebtController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $debts = Debt::where('user_id', $userId)
            ->with('bankAccount')
            ->orderBy('id', 'desc')
            ->get();

        $accounts = BankAccount::where('user_id', $userId)->get();

        $unlinkedTransactions = \App\Models\Transaction::where('user_id', $userId)
            ->whereNull('debt_id')
            ->where(function ($q) {
                $q->where('type', 'expense')
                  ->orWhere('amount', '<', 0);
            })
            ->with('bankAccount')
            ->orderBy('booked_at', 'desc')
            ->take(300)
            ->get();

        return view('debts.index', [
            'debts' => $debts->map(function($d) {
                $paidThisMonth = $d->transactions()
                    ->where('type', 'expense')
                    ->whereBetween('booked_at', [
                        now()->startOfMonth()->toDateString(),
                        now()->endOfMonth()->toDateString()
                    ])
                    ->exists();

                return [
                    'id' => $d->id,
                    'name' => $d->name,
                    'type' => $d->type,
                    'principal' => (float) $d->principal,
                    'current_balance' => (float) $d->current_balance,
                    'interest_rate' => (float) $d->interest_rate,
                    'monthly_payment' => (float) $d->monthly_payment,
                    'start_date' => $d->start_date->format('Y-m-d'),
                    'end_date' => $d->end_date?->format('Y-m-d'),
                    'bank_account_id' => $d->bank_account_id,
                    'bank_account_name' => $d->bankAccount->name ?? null,
                    'paid_this_month' => $paidThisMonth,
                ];
            }),
            'accounts' => $accounts->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->name,
            ]),
            'unlinkedTransactions' => $unlinkedTransactions->map(fn($t) => [
                'id' => $t->id,
                'description' => $t->description,
                'amount' => (float) $t->amount,
                'booked_at' => $t->booked_at->format('Y-m-d'),
                'account_name' => $t->bankAccount->name ?? 'Conta Desconhecida',
                'month_label' => $t->booked_at->locale('pt')->translatedFormat('F Y'),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = $request->user()->id;

        if ($request->input('use_simulator') == '1') {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'type' => 'required|in:mortgage,car,personal,credit_card,other',
                'principal' => 'required|numeric|min:0.01',
                'duration_months' => 'required|integer|min:1',
                'start_date' => 'required|date',
                'bank_account_id' => 'nullable|exists:bank_accounts,id',
                'interest_rate' => 'nullable|numeric|min:0|max:1',
                'monthly_payment' => 'nullable|numeric|min:0',
                'current_balance' => 'nullable|numeric|min:0',
            ]);

            $principal = (float) $validated['principal'];
            $durationMonths = (int) $validated['duration_months'];
            $startDate = \Carbon\Carbon::parse($validated['start_date']);
            $endDate = $startDate->copy()->addMonths($durationMonths);

            $interestRate = isset($validated['interest_rate']) && $validated['interest_rate'] !== '' ? (float) $validated['interest_rate'] : null;
            $monthlyPayment = isset($validated['monthly_payment']) && $validated['monthly_payment'] !== '' ? (float) $validated['monthly_payment'] : null;

            if ($monthlyPayment !== null && $monthlyPayment > 0 && ($interestRate === null || $interestRate == 0)) {
                // Option 1: Calculate implied interest rate
                $interestRate = $this->calculateImpliedInterestRate($principal, $monthlyPayment, $durationMonths);
            } elseif ($interestRate !== null && ($monthlyPayment === null || $monthlyPayment == 0)) {
                // Option 2: Calculate monthly payment
                $r = $interestRate / 12;
                if ($r <= 0) {
                    $monthlyPayment = $principal / $durationMonths;
                } else {
                    $pow = pow(1 + $r, $durationMonths);
                    $monthlyPayment = $principal * ($r * $pow) / ($pow - 1);
                }
            } elseif ($monthlyPayment !== null && $interestRate !== null) {
                // Both provided, just use them
            } else {
                // Fallback: default to 0 interest rate and simple division
                $interestRate = 0.0;
                $monthlyPayment = $principal / $durationMonths;
            }

            // Estimate current balance if not provided
            if (isset($validated['current_balance']) && $validated['current_balance'] !== '') {
                $currentBalance = (float) $validated['current_balance'];
            } else {
                $passedMonths = $startDate->diffInMonths(now());
                if ($passedMonths <= 0) {
                    $currentBalance = $principal;
                } elseif ($passedMonths >= $durationMonths) {
                    $currentBalance = 0.0;
                } else {
                    $currentBalance = $this->calculateRemainingBalance($principal, $interestRate, $monthlyPayment, $passedMonths);
                }
            }

            $debtData = [
                'user_id' => $userId,
                'name' => $validated['name'],
                'type' => $validated['type'],
                'principal' => $principal,
                'current_balance' => $currentBalance,
                'interest_rate' => $interestRate,
                'monthly_payment' => $monthlyPayment,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'bank_account_id' => $validated['bank_account_id'] ?? null,
            ];

            Debt::create($debtData);

            return redirect()->back()->with('success', 'Plano de crédito associado e dívida criada com sucesso.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:mortgage,car,personal,credit_card,other',
            'principal' => 'required|numeric|min:0.01',
            'current_balance' => 'nullable|numeric|min:0',
            'interest_rate' => 'nullable|numeric|min:0|max:1',
            'monthly_payment' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
        ]);

        $principal = (float) $validated['principal'];
        $monthlyPayment = (float) $validated['monthly_payment'];
        $startDate = \Carbon\Carbon::parse($validated['start_date']);

        // Estimate interest rate if not provided and end_date is present
        if (isset($validated['interest_rate']) && $validated['interest_rate'] !== '') {
            $interestRate = (float) $validated['interest_rate'];
        } else {
            if (isset($validated['end_date']) && $validated['end_date'] !== '') {
                $endDate = \Carbon\Carbon::parse($validated['end_date']);
                $durationMonths = $startDate->diffInMonths($endDate);
                if ($durationMonths > 0) {
                    $interestRate = $this->calculateImpliedInterestRate($principal, $monthlyPayment, $durationMonths);
                } else {
                    $interestRate = 0.0;
                }
            } else {
                $interestRate = 0.0;
            }
        }

        if (isset($validated['current_balance']) && $validated['current_balance'] !== '') {
            $currentBalance = (float) $validated['current_balance'];
        } else {
            $passedMonths = $startDate->diffInMonths(now());
            if ($passedMonths <= 0) {
                $currentBalance = $principal;
            } else {
                $currentBalance = $this->calculateRemainingBalance($principal, $interestRate, $monthlyPayment, $passedMonths);
            }
        }

        Debt::create(array_merge($validated, [
            'user_id' => $userId,
            'interest_rate' => $interestRate,
            'current_balance' => $currentBalance,
        ]));

        return redirect()->back()->with('success', 'Dívida / Passivo criado com sucesso.');
    }

    private function calculateImpliedInterestRate(float $principal, float $monthlyPayment, int $durationMonths): float
    {
        if ($monthlyPayment * $durationMonths <= $principal) {
            return 0.0;
        }

        $r = (($monthlyPayment * $durationMonths) / $principal - 1) / $durationMonths;
        if ($r <= 0) {
            $r = 0.01;
        }

        $tolerance = 1e-7;
        $maxIterations = 100;

        for ($i = 0; $i < $maxIterations; $i++) {
            $pow = pow(1 + $r, -$durationMonths);
            $f = $monthlyPayment * (1 - $pow) - $principal * $r;
            $fPrime = $monthlyPayment * $durationMonths * pow(1 + $r, -$durationMonths - 1) - $principal;

            if (abs($fPrime) < 1e-12) {
                break;
            }

            $nextR = $r - $f / $fPrime;
            if ($nextR <= 0) {
                $r = $r / 2;
                continue;
            }

            if (abs($nextR - $r) < $tolerance) {
                $r = $nextR;
                break;
            }
            $r = $nextR;
        }

        return $r * 12; // Nominal annual rate
    }

    private function calculateRemainingBalance(float $principal, float $interestRate, float $monthlyPayment, int $passedMonths): float
    {
        $r = $interestRate / 12;
        $balance = $principal;

        if ($r <= 0) {
            return max(0.0, $principal - ($monthlyPayment * $passedMonths));
        }

        for ($i = 0; $i < $passedMonths; $i++) {
            $interest = $balance * $r;
            $amortization = $monthlyPayment - $interest;
            $balance -= $amortization;
            if ($balance <= 0) {
                return 0.0;
            }
        }

        return max(0.0, $balance);
    }

    public function update(Request $request, Debt $debt): RedirectResponse
    {
        if ($debt->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:mortgage,car,personal,credit_card,other',
            'principal' => 'required|numeric|min:0.01',
            'current_balance' => 'required|numeric|min:0',
            'interest_rate' => 'required|numeric|min:0|max:1',
            'monthly_payment' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
        ]);

        $debt->update($validated);

        return redirect()->back()->with('success', 'Crédito / Passivo atualizado com sucesso.');
    }

    public function destroy(Debt $debt): RedirectResponse
    {
        if ($debt->user_id !== auth()->id()) {
            abort(403);
        }

        $debt->delete();

        return redirect()->back()->with('success', 'Dívida / Passivo eliminada com sucesso.');
    }

    public function pay(Request $request, Debt $debt): RedirectResponse
    {
        if ($debt->user_id !== auth()->id()) {
            abort(403);
        }

        $paymentType = $request->input('payment_type');

        if ($paymentType === 'link') {
            $validated = $request->validate([
                'payment_type' => 'required|in:link,manual',
                'transaction_id' => [
                    'required',
                    \Illuminate\Validation\Rule::exists('transactions', 'id')->where('user_id', auth()->id()),
                ],
            ]);

            $transaction = \App\Models\Transaction::findOrFail($validated['transaction_id']);

            $transaction->update([
                'debt_id' => $debt->id,
                'is_reconciled' => true,
            ]);

            $debt->current_balance = max(0.00, $debt->current_balance - abs((float)$transaction->amount));
            $debt->save();

            return redirect()->back()->with('success', 'Pagamento associado e saldo atualizado com sucesso.');
        } else {
            $validated = $request->validate([
                'payment_type' => 'required|in:link,manual',
                'amount' => 'required|numeric|min:0.01',
                'bank_account_id' => [
                    'required',
                    \Illuminate\Validation\Rule::exists('bank_accounts', 'id')->where('user_id', auth()->id()),
                ],
                'booked_at' => 'required|date',
            ]);

            $amount = (float) $validated['amount'];
            
            \App\Models\Transaction::create([
                'user_id' => auth()->id(),
                'bank_account_id' => $validated['bank_account_id'],
                'amount' => -$amount,
                'currency' => 'EUR',
                'description' => 'Pagamento de Crédito: ' . $debt->name,
                'booked_at' => $validated['booked_at'],
                'type' => 'expense',
                'is_reconciled' => true,
                'debt_id' => $debt->id,
            ]);

            $debt->current_balance = max(0.00, $debt->current_balance - $amount);
            $debt->save();

            return redirect()->back()->with('success', 'Pagamento registado e saldo atualizado com sucesso.');
        }
    }
}
