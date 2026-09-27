<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startSection('page_title', 'Dashboard'); ?>

<?php $__env->startSection('header_actions'); ?>
    <form method="GET" action="<?php echo e(route('dashboard')); ?>" id="monthFilterForm" class="flex items-center">
        <select name="month" onchange="document.getElementById('monthFilterForm').submit()"
                class="px-3 py-1.5 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors cursor-pointer">
            <?php $__currentLoopData = $available_months; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($m['value']); ?>" <?php echo e($m['value'] === $selected_month ? 'selected' : ''); ?>>
                    <?php echo e($m['label']); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if($pending_approvals_count > 0): ?>
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 shadow-lg shadow-amber-500/5">
            <div class="flex items-center gap-3">
                <span class="text-xl">📥</span>
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-300">Transações por Aprovar</div>
                    <div class="text-xs text-slate-400 mt-0.5">Identificámos <strong class="text-amber-400"><?php echo e($pending_approvals_count); ?></strong> transações novas que necessitam da sua validação.</div>
                </div>
            </div>
            <a href="<?php echo e(route('transactions.index', ['approval_status' => 'pending'])); ?>" class="custom-btn custom-btn-secondary text-xs py-1.5 px-3 self-start sm:self-auto bg-amber-500/10 border-amber-500/20 hover:bg-amber-500/20 text-amber-300">
                Rever e Aprovar
            </a>
        </div>
    <?php endif; ?>

    
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <?php
            $kpis = [
                [
                    'label' => 'Saldo Total',
                    'value' => '€ ' . number_format($balances['total_balance'], 2, ',', '.'),
                    'icon' => '🏦',
                    'color' => 'teal',
                    'sub' => count($accounts) . ' conta(s) ativa(s)',
                ],
                [
                    'label' => 'Investimentos',
                    'value' => '€ ' . number_format($balances['total_investments'], 2, ',', '.'),
                    'icon' => '📈',
                    'color' => 'emerald',
                    'sub' => ($balances['investment_gain_loss_percent'] >= 0 ? '+' : '') . number_format($balances['investment_gain_loss_percent'], 2) . '% retorno total',
                ],
                [
                    'label' => 'Passivos / Dívidas',
                    'value' => '€ ' . number_format($balances['total_debt'], 2, ',', '.'),
                    'icon' => '💳',
                    'color' => 'rose',
                    'sub' => 'total em dívida',
                ],
                [
                    'label' => 'Património Líquido',
                    'value' => '€ ' . number_format($balances['net_worth'], 2, ',', '.'),
                    'icon' => '⚡',
                    'color' => $balances['net_worth'] >= 0 ? 'amber' : 'rose',
                    'sub' => 'ativos − passivos',
                ],
            ];
        ?>

        <?php $__currentLoopData = $kpis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kpi): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $colorMap = [
                    'teal'    => ['bg' => 'bg-teal-500/10',    'border' => 'border-teal-500/20',    'text' => 'text-teal-400'],
                    'emerald' => ['bg' => 'bg-emerald-500/10', 'border' => 'border-emerald-500/20', 'text' => 'text-emerald-400'],
                    'rose'    => ['bg' => 'bg-rose-500/10',    'border' => 'border-rose-500/20',    'text' => 'text-rose-400'],
                    'amber'   => ['bg' => 'bg-amber-500/10',   'border' => 'border-amber-500/20',   'text' => 'text-amber-400'],
                ];
                $c = $colorMap[$kpi['color']] ?? $colorMap['teal'];
            ?>
            <div class="premium-card <?php echo e($c['bg']); ?> <?php echo e($c['border']); ?> p-4 flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400"><?php echo e($kpi['label']); ?></span>
                    <span class="text-lg"><?php echo e($kpi['icon']); ?></span>
                </div>
                <div class="text-xl sm:text-2xl font-bold <?php echo e($c['text']); ?> premium-font-display"><?php echo e($kpi['value']); ?></div>
                <div class="text-[10px] text-slate-500"><?php echo e($kpi['sub']); ?></div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        
        <div class="lg:col-span-2 space-y-6">

            
            <div class="premium-card bg-slate-900/40 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-200">Resumo de Caixa deste Mês</h2>
                    <span class="custom-badge glass-glow-teal text-[10px]">Balanço Mensal</span>
                </div>

                <div class="grid grid-cols-3 gap-4 mb-4 text-center">
                    <div class="p-3 rounded-xl bg-emerald-500/5 border border-emerald-500/10">
                        <div class="text-[9px] font-bold text-slate-500 uppercase tracking-wider">Total Receitas</div>
                        <div class="text-base font-bold text-emerald-400 mt-1">
                            +€ <?php echo e(number_format($monthly_balance['income'], 2, ',', '.')); ?>

                        </div>
                    </div>
                    <div class="p-3 rounded-xl bg-rose-500/5 border border-rose-500/10">
                        <div class="text-[9px] font-bold text-slate-500 uppercase tracking-wider">Total Despesas</div>
                        <div class="text-base font-bold text-rose-400 mt-1">
                            -€ <?php echo e(number_format($monthly_balance['expense'], 2, ',', '.')); ?>

                        </div>
                    </div>
                    <div class="p-3 rounded-xl <?php echo e($monthly_balance['balance'] >= 0 ? 'bg-amber-500/5 border-amber-500/10' : 'bg-rose-500/10 border-rose-500/20'); ?>">
                        <div class="text-[9px] font-bold text-slate-500 uppercase tracking-wider">Saldo Restante</div>
                        <div class="text-base font-bold <?php echo e($monthly_balance['balance'] >= 0 ? 'text-amber-400' : 'text-rose-400'); ?> mt-1">
                            € <?php echo e(number_format($monthly_balance['balance'], 2, ',', '.')); ?>

                        </div>
                    </div>
                </div>

                
                <div class="border-t border-[var(--border-glass)] pt-4">
                    <div class="text-xs font-bold text-slate-400 mb-2.5">Detalhamento das Receitas</div>
                    <?php if(collect($monthly_balance['incomes'])->isEmpty()): ?>
                        <div class="text-center py-4 text-slate-500 text-xs">
                            Sem receitas registadas neste mês.
                        </div>
                    <?php else: ?>
                        <div class="space-y-2 max-h-40 overflow-y-auto pr-1">
                            <?php $__currentLoopData = $monthly_balance['incomes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="flex items-center justify-between py-1.5 px-3 rounded-lg bg-slate-950/20 border border-white/5">
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-200 truncate"><?php echo e($inc['description']); ?></div>
                                        <div class="text-[9px] text-slate-500"><?php echo e($inc['booked_at']); ?></div>
                                    </div>
                                    <div class="text-xs font-bold text-emerald-400">
                                        +€ <?php echo e(number_format($inc['amount'], 2, ',', '.')); ?>

                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            
            <div class="premium-card bg-slate-900/40 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-200">Fluxo de Caixa — Últimos 6 Meses</h2>
                    <span class="custom-badge glass-glow-teal text-[10px]">Receita vs Despesa</span>
                </div>
                <div class="relative h-48">
                    <canvas id="cashflowChart"></canvas>
                </div>
            </div>

            
            <div class="premium-card bg-slate-900/40 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-200">Últimas Transações</h2>
                    <a href="<?php echo e(route('transactions.index')); ?>" class="text-xs text-[var(--color-primary)] hover:text-teal-300 transition-colors">Ver todas →</a>
                </div>

                <?php if($recent_transactions->isEmpty()): ?>
                    <div class="text-center py-8 text-slate-500 text-sm">
                        <div class="text-3xl mb-2">💸</div>
                        <p>Sem transações ainda.</p>
                        <a href="<?php echo e(route('transactions.index')); ?>" class="text-xs text-[var(--color-primary)] mt-1 inline-block">Adicionar primeira transação →</a>
                    </div>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php $__currentLoopData = $recent_transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="flex items-center justify-between gap-3 py-2 px-3 rounded-xl hover:bg-slate-800/40 transition-colors group">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm flex-shrink-0"
                                         style="background-color: <?php echo e($tx['category_color']); ?>18; color: <?php echo e($tx['category_color']); ?>">
                                        <?php echo e($tx['category_icon']); ?>

                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-200 truncate">
                                            <?php echo e($tx['merchant_name'] ?? $tx['description']); ?>

                                        </div>
                                        <div class="text-[10px] text-slate-500 flex items-center gap-1.5 flex-wrap">
                                            <span><?php echo e($tx['account_name']); ?></span>
                                            <span>·</span>
                                            <span><?php echo e(\Carbon\Carbon::parse($tx['booked_at'])->format('d M')); ?></span>
                                            <?php if(!empty($tx['debt_name'])): ?>
                                                <span class="inline-flex items-center text-[8px] px-1.5 py-0.2 rounded bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                                    💳 <?php echo e($tx['debt_name']); ?>

                                                </span>
                                            <?php endif; ?>
                                            <?php if(!empty($tx['investment_name'])): ?>
                                                <span class="inline-flex items-center text-[8px] px-1.5 py-0.2 rounded bg-teal-500/10 text-teal-400 border border-teal-500/20">
                                                    📈 <?php echo e($tx['investment_name']); ?>

                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-xs font-bold flex-shrink-0 <?php echo e($tx['type'] === 'income' ? 'text-emerald-400' : 'text-rose-400'); ?>">
                                    <?php echo e($tx['type'] === 'income' ? '+' : '-'); ?>€ <?php echo e(number_format(abs($tx['amount']), 2, ',', '.')); ?>

                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        
        <div class="space-y-6">

            
            <div class="premium-card bg-slate-900/40 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-200">Contas Bancárias</h2>
                    <a href="<?php echo e(route('accounts.index')); ?>" class="text-xs text-[var(--color-primary)] hover:text-teal-300 transition-colors">Gerir →</a>
                </div>
                <?php if($accounts->isEmpty()): ?>
                    <div class="text-center py-4 text-slate-500 text-xs">
                        <div class="text-2xl mb-2">🏦</div>
                        <p>Sem contas. <a href="<?php echo e(route('accounts.index')); ?>" class="text-[var(--color-primary)]">Ligar conta →</a></p>
                    </div>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $acc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="flex items-center justify-between px-3 py-2 rounded-lg bg-slate-950/30 border border-white/5">
                                <div>
                                    <div class="text-xs font-semibold text-slate-200"><?php echo e($acc['name']); ?></div>
                                    <div class="text-[10px] text-slate-500"><?php echo e($acc['bank_name']); ?></div>
                                </div>
                                <div class="text-xs font-bold text-teal-400">€ <?php echo e(number_format($acc['balance'], 2, ',', '.')); ?></div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>

            
            <div class="premium-card bg-slate-900/40 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-200">Distribuição de Despesas</h2>
                    <span class="text-[10px] text-slate-500 font-semibold uppercase tracking-wider">Mês Selecionado</span>
                </div>
                
                <?php if($expenses_by_category->isEmpty()): ?>
                    <div class="text-center py-10 text-slate-500 text-xs">
                        <div class="text-3xl mb-2">📊</div>
                        <p>Sem despesas registadas neste mês.</p>
                    </div>
                <?php else: ?>
                    <div class="relative h-44 mb-4">
                        <canvas id="expensesPieChart"></canvas>
                    </div>
                    <div class="space-y-1.5 max-h-36 overflow-y-auto pr-1">
                        <?php $__currentLoopData = $expenses_by_category; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $exp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="text-slate-400 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full" style="background-color: <?php echo e($exp['category_color']); ?>"></span>
                                    <span><?php echo e($exp['category_icon']); ?></span>
                                    <span class="truncate max-w-[120px]"><?php echo e($exp['category_name']); ?></span>
                                </span>
                                <span class="font-semibold text-slate-200">
                                    € <?php echo e(number_format($exp['total_amount'], 2, ',', '.')); ?>

                                </span>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>

            
            <div class="premium-card bg-slate-900/40 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-200">Orçamentos do Mês</h2>
                    <a href="<?php echo e(route('budgets.index')); ?>" class="text-xs text-[var(--color-primary)] hover:text-teal-300 transition-colors">Gerir →</a>
                </div>
                <?php if($budgets->isEmpty()): ?>
                    <div class="text-center py-4 text-slate-500 text-xs">
                        <div class="text-2xl mb-2">🎯</div>
                        <p>Sem orçamentos. <a href="<?php echo e(route('budgets.index')); ?>" class="text-[var(--color-primary)]">Criar →</a></p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php $__currentLoopData = $budgets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $budget): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $pct = $budget['percent'];
                                $barColor = $pct >= 100 ? '#f43f5e' : ($pct >= 75 ? '#f59e0b' : '#14b8a6');
                            ?>
                            <div>
                                <div class="flex items-center justify-between text-[10px] mb-1.5">
                                    <span class="font-semibold text-slate-300 flex items-center gap-1">
                                        <span><?php echo e($budget['category_icon']); ?></span>
                                        <span><?php echo e($budget['category_name']); ?></span>
                                    </span>
                                    <span class="text-slate-400">
                                        €<?php echo e(number_format($budget['spent'], 2, ',', '.')); ?> / €<?php echo e(number_format($budget['limit'], 2, ',', '.')); ?>

                                    </span>
                                </div>
                                <div class="budget-progress-container">
                                    <div class="budget-progress-bar transition-all duration-700"
                                         style="width: <?php echo e(min($pct, 100)); ?>%; background-color: <?php echo e($barColor); ?>;">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
    const cashflowData = <?php echo json_encode($cashflow_chart, 15, 512) ?>;

    const ctx = document.getElementById('cashflowChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: cashflowData.map(d => d.label),
                datasets: [
                    {
                        label: 'Receita',
                        data: cashflowData.map(d => d.income),
                        backgroundColor: 'rgba(52, 211, 153, 0.5)',
                        borderColor: 'rgba(52, 211, 153, 0.8)',
                        borderWidth: 1,
                        borderRadius: 6,
                    },
                    {
                        label: 'Despesa',
                        data: cashflowData.map(d => d.expense),
                        backgroundColor: 'rgba(244, 63, 94, 0.4)',
                        borderColor: 'rgba(244, 63, 94, 0.7)',
                        borderWidth: 1,
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: { color: '#94a3b8', font: { size: 10, family: 'Inter' } }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        borderColor: 'rgba(255,255,255,0.08)',
                        borderWidth: 1,
                        titleColor: '#e2e8f0',
                        bodyColor: '#94a3b8',
                        callbacks: {
                            label: ctx => `${ctx.dataset.label}: €${ctx.parsed.y.toLocaleString('pt-PT', {minimumFractionDigits: 2})}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(255,255,255,0.04)' },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    },
                    y: {
                        grid: { color: 'rgba(255,255,255,0.04)' },
                        ticks: {
                            color: '#64748b',
                            font: { size: 10 },
                            callback: v => '€' + v.toLocaleString('pt-PT')
                        }
                    }
                }
            }
        });
    }

    const expensesByCategory = <?php echo json_encode($expenses_by_category, 15, 512) ?>;
    const pieCtx = document.getElementById('expensesPieChart');
    if (pieCtx && expensesByCategory.length > 0) {
        new Chart(pieCtx, {
            type: 'doughnut',
            data: {
                labels: expensesByCategory.map(e => e.category_name),
                datasets: [{
                    data: expensesByCategory.map(e => e.total_amount),
                    backgroundColor: expensesByCategory.map(e => e.category_color),
                    borderWidth: 1,
                    borderColor: 'rgba(15, 23, 42, 0.8)',
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        borderColor: 'rgba(255,255,255,0.08)',
                        borderWidth: 1,
                        titleColor: '#e2e8f0',
                        bodyColor: '#94a3b8',
                        callbacks: {
                            label: ctx => ` ${ctx.label}: €${ctx.parsed.toLocaleString('pt-PT', {minimumFractionDigits: 2})}`
                        }
                    }
                }
            }
        });
    }
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/hugolemos/Desktop/dev/finance-control/resources/views/dashboard.blade.php ENDPATH**/ ?>