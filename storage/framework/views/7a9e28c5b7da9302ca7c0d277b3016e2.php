<?php $__env->startSection('title', 'Investimentos'); ?>
<?php $__env->startSection('page_title', 'Portfólio de Investimentos'); ?>

<?php $__env->startSection('header_actions'); ?>
    <div class="flex flex-wrap items-center justify-end gap-2">
        <form method="POST" action="<?php echo e(route('investments.sync-prices')); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" class="custom-btn custom-btn-secondary text-xs py-1.5 px-3 flex items-center">
                <svg class="w-3.5 h-3.5 mr-1.5 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 7.89H18m0 0V4"/></svg>
                Atualizar Cotações
            </button>
        </form>
        <form method="POST" action="<?php echo e(route('investments.sync-coinbase')); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" class="custom-btn custom-btn-secondary text-xs py-1.5 px-3 flex items-center">
                <svg class="w-3.5 h-3.5 mr-1.5 text-sky-400" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12c0 6.627-5.373 12-12 12S0 18.627 0 12 5.373 0 12 0s12 5.373 12 12zm-12 6c3.313 0 6-2.687 6-6s-2.687-6-6-6-6 2.687-6 6 2.687 6 6 6z"/></svg>
                Sincronizar Coinbase
            </button>
        </form>
        <button onclick="document.getElementById('modal-import-csv').classList.remove('hidden')"
                class="custom-btn custom-btn-secondary text-xs py-1.5 px-3">
            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Importar CSV
        </button>
        <button onclick="document.getElementById('modal-add-investment').classList.remove('hidden')"
                class="custom-btn custom-btn-primary text-xs py-1.5 px-3">
            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Novo Ativo
        </button>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $totalValue = collect($investments)->sum('current_value');
        $totalCost = collect($investments)->sum('total_cost');
        $totalGainLoss = $totalValue - $totalCost;
        $totalGainLossPct = $totalCost > 0 ? ($totalGainLoss / $totalCost) * 100 : 0;
    ?>

    
    <?php if(count($investments) > 0): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="premium-card bg-teal-500/10 border-teal-500/20 p-4">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Valor Atual</div>
                <div class="text-xl font-bold text-teal-400 premium-font-display">€ <?php echo e(number_format($totalValue, 2, ',', '.')); ?></div>
            </div>
            <div class="premium-card bg-slate-900/40 p-4">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Custo Total</div>
                <div class="text-xl font-bold text-slate-200 premium-font-display">€ <?php echo e(number_format($totalCost, 2, ',', '.')); ?></div>
            </div>
            <div class="premium-card <?php echo e($totalGainLoss >= 0 ? 'bg-emerald-500/10 border-emerald-500/20' : 'bg-rose-500/10 border-rose-500/20'); ?> p-4">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Ganho / Perda</div>
                <div class="text-xl font-bold <?php echo e($totalGainLoss >= 0 ? 'text-emerald-400' : 'text-rose-400'); ?> premium-font-display">
                    <?php echo e($totalGainLoss >= 0 ? '+' : ''); ?>€ <?php echo e(number_format($totalGainLoss, 2, ',', '.')); ?>

                    <span class="text-xs font-normal">(<?php echo e($totalGainLoss >= 0 ? '+' : ''); ?><?php echo e(number_format($totalGainLossPct, 2)); ?>%)</span>
                </div>
            </div>
            <div class="premium-card bg-slate-900/40 p-4 flex flex-col justify-between">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Cotações Automáticas</div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="text-xs font-semibold text-slate-200">Mercados Sincronizados</span>
                </div>
                <div class="text-[10px] text-slate-500 mt-1">Cotações atualizadas em segundo plano</div>
            </div>
        </div>
    <?php endif; ?>

    
    <?php if(count($investments) === 0): ?>
        <div class="premium-card bg-slate-900/40 text-center py-16 text-slate-500">
            <div class="text-5xl mb-3">📈</div>
            <p class="text-sm font-medium">Portfólio vazio.</p>
            <p class="text-xs mt-1 mb-4">Adicione as suas ações, ETFs, PPRs ou criptoativos.</p>
            <button onclick="document.getElementById('modal-add-investment').classList.remove('hidden')"
                    class="custom-btn custom-btn-primary text-xs py-2 px-4">Adicionar Primeiro Ativo</button>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            
            <div class="lg:col-span-2 space-y-4">
                <?php $__currentLoopData = $investments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $typeLabels = ['stock' => 'Ação', 'etf' => 'ETF', 'bond' => 'Obrigação', 'crypto' => 'Cripto', 'ppr' => 'PPR', 'other' => 'Outro'];
                        $typeColors = ['stock' => 'teal', 'etf' => 'emerald', 'bond' => 'sky', 'crypto' => 'amber', 'ppr' => 'violet', 'other' => 'slate'];
                        $tc = $typeColors[$inv['type']] ?? 'slate';
                    ?>
                    <div class="premium-card bg-slate-900/40 p-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-4 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-<?php echo e($tc); ?>-500/10 border border-<?php echo e($tc); ?>-500/20 text-<?php echo e($tc); ?>-400 flex items-center justify-center text-xs font-bold flex-shrink-0">
                                    <?php echo e(strtoupper(substr($inv['ticker'] ?? $inv['name'], 0, 3))); ?>

                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-slate-200 truncate"><?php echo e($inv['name']); ?></div>
                                    <div class="text-[10px] text-slate-500 flex flex-wrap items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-400"><?php echo e($typeLabels[$inv['type']] ?? $inv['type']); ?></span>
                                        <?php if($inv['ticker']): ?> <span class="font-mono text-slate-300 font-semibold"><?php echo e($inv['ticker']); ?></span> <?php endif; ?>
                                        <span><?php echo e(number_format($inv['units'], 4)); ?> un.</span>
                                        <?php if($inv['interest_rate'] !== null): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-semibold">
                                                <?php echo e(number_format($inv['interest_rate'] * 100, 2)); ?>% a.a.
                                            </span>
                                        <?php endif; ?>
                                        <?php if($inv['has_live_price']): ?>
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-teal-500/10 text-teal-400 text-[9px] font-semibold border border-teal-500/20" title="Cotação atualizada automaticamente às <?php echo e($inv['price_updated_at']); ?>">
                                                <span class="w-1.5 h-1.5 rounded-full bg-teal-400 animate-pulse"></span>
                                                Auto (<?php echo e($inv['price_updated_at_humans']); ?>)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-2 flex-shrink-0">
                                <div class="text-right">
                                    <div class="text-sm font-bold text-teal-400">€ <?php echo e(number_format($inv['current_value'], 2, ',', '.')); ?></div>
                                    <div class="text-[10px] <?php echo e($inv['gain_loss'] >= 0 ? 'text-emerald-400' : 'text-rose-400'); ?>">
                                        <?php echo e($inv['gain_loss'] >= 0 ? '+' : ''); ?><?php echo e(number_format($inv['gain_loss_percent'], 2)); ?>%
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button onclick="document.getElementById('modal-add-tx-<?php echo e($inv['id']); ?>').classList.remove('hidden')"
                                            class="custom-btn custom-btn-secondary text-[10px] py-1.5 px-2"
                                            title="Adicionar Transação">
                                        + Transação
                                    </button>
                                    <button @click="$dispatch('open-edit-investment-modal', { 
                                        id: <?php echo e($inv['id']); ?>,
                                        name: '<?php echo e(addslashes($inv['name'])); ?>',
                                        ticker: '<?php echo e($inv['ticker'] ?? ''); ?>',
                                        type: '<?php echo e($inv['type']); ?>',
                                        currency: '<?php echo e($inv['currency']); ?>',
                                        units: <?php echo e($inv['units']); ?>,
                                        avg_buy_price: <?php echo e($inv['avg_buy_price']); ?>,
                                        current_price: <?php echo e($inv['current_price']); ?>,
                                        interest_rate: '<?php echo e($inv['interest_rate'] !== null ? $inv['interest_rate'] * 100 : ''); ?>'
                                    })"
                                            class="text-slate-500 hover:text-[var(--color-primary)] transition-colors p-1" 
                                            title="Editar Ativo">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                        </svg>
                                    </button>
                                    <form action="<?php echo e(route('investments.destroy', $inv['id'])); ?>" method="POST" onsubmit="return confirm('Tem a certeza que deseja remover este ativo de investimento?')" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="text-slate-500 hover:text-rose-400 transition-colors p-1" title="Remover Ativo">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php if($inv['needs_update']): ?>
                            <div class="mt-3 p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-2 text-amber-400">
                                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span><?php echo e($inv['needs_update_reason']); ?></span>
                                </div>
                                <button onclick="document.getElementById('modal-add-tx-<?php echo e($inv['id']); ?>').classList.remove('hidden')"
                                        class="text-[10px] font-bold text-amber-400 hover:text-amber-300 transition-colors uppercase tracking-wider whitespace-nowrap">
                                    Registar Lucro/Despesa
                                </button>
                            </div>
                        <?php endif; ?>

                        
                        <div class="mt-3 pt-3 border-t border-[var(--border-glass)] grid grid-cols-3 sm:grid-cols-4 gap-2 text-center">
                            <div>
                                <div class="text-[10px] text-slate-500">Preço Médio</div>
                                <div class="text-xs font-semibold text-slate-300">€ <?php echo e(number_format($inv['avg_buy_price'], 4, ',', '.')); ?></div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-500">Preço Atual</div>
                                <div class="text-xs font-semibold text-slate-300">€ <?php echo e(number_format($inv['current_price'], 4, ',', '.')); ?></div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-500">Custo Total</div>
                                <div class="text-xs font-semibold text-slate-300">€ <?php echo e(number_format($inv['total_cost'], 2, ',', '.')); ?></div>
                            </div>
                            <div class="hidden sm:block">
                                <div class="text-[10px] text-slate-500">Lucro / Prejuízo</div>
                                <div class="text-xs font-bold <?php echo e($inv['gain_loss'] >= 0 ? 'text-emerald-400' : 'text-rose-400'); ?>">
                                    <?php echo e($inv['gain_loss'] >= 0 ? '+' : ''); ?>€ <?php echo e(number_format($inv['gain_loss'], 2, ',', '.')); ?>

                                </div>
                            </div>
                        </div>
                    </div>

                    
                    <div id="modal-add-tx-<?php echo e($inv['id']); ?>" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
                        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-add-tx-<?php echo e($inv['id']); ?>').classList.add('hidden')"></div>
                        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10">
                            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-1"><?php echo e($inv['name']); ?></h3>
                            <p class="text-xs text-slate-400 mb-5">Registar nova transação de investimento</p>
                            <form method="POST" action="<?php echo e(route('investments.transaction', $inv['id'])); ?>" class="space-y-4">
                                <?php echo csrf_field(); ?>
                                <div class="grid grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                                        <select name="type" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                            <option value="buy">Compra</option>
                                            <option value="sell">Venda</option>
                                            <option value="dividend">Dividendo</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Unidades *</label>
                                        <input type="number" name="units" step="0.000001" min="0.000001" required placeholder="0.00"
                                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Preço *</label>
                                        <input type="number" name="price" step="0.0001" min="0.0001" required placeholder="0.00"
                                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Comissões (€) *</label>
                                        <input type="number" name="fees" step="0.01" min="0" value="0" required
                                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data *</label>
                                        <input type="date" name="transacted_at" required value="<?php echo e(date('Y-m-d')); ?>"
                                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                    </div>
                                </div>

                                
                                <div x-data="{ linkBankTx: false }">
                                    <div class="flex items-center gap-2 mb-3">
                                        <input type="checkbox" name="create_bank_transaction" id="create_bank_transaction_<?php echo e($inv['id']); ?>" value="1" x-model="linkBankTx"
                                               class="rounded bg-slate-950/60 border border-[var(--border-glass)] text-[var(--color-primary)] focus:ring-[var(--color-primary)]">
                                        <label for="create_bank_transaction_<?php echo e($inv['id']); ?>" class="text-[10px] font-bold uppercase tracking-wider text-slate-400 cursor-pointer">
                                            Refletir na Conta Bancária (Criar Despesa/Receita)
                                        </label>
                                    </div>
                                    <div x-show="linkBankTx" class="grid grid-cols-1 gap-3 p-3 rounded-xl bg-slate-950/40 border border-[var(--border-glass)] mb-3" style="display: none;">
                                        <div>
                                            <label class="block text-[9px] font-bold uppercase tracking-wider text-slate-500 mb-1">Escolher Conta Bancária *</label>
                                            <select name="bank_account_id" :required="linkBankTx" class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                                <option value="">-- Selecione uma conta --</option>
                                                <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $acc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <option value="<?php echo e($acc['id']); ?>"><?php echo e($acc['name']); ?> (<?php echo e(number_format($acc['balance'], 2, ',', '.')); ?> €)</option>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                            <p class="text-[9px] text-slate-500 mt-1">
                                                Irá criar automaticamente uma despesa (compra) ou receita (venda/dividendo) reconciliada na conta escolhida.
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex gap-3 pt-2">
                                    <button type="button" onclick="document.getElementById('modal-add-tx-<?php echo e($inv['id']); ?>').classList.add('hidden')"
                                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Guardar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            
            <div class="space-y-6">
                
                <div class="premium-card bg-slate-900/40 p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-bold text-slate-200">Distribuição por Ativo</h2>
                        <span class="custom-badge glass-glow-teal text-[10px]">Alocação %</span>
                    </div>
                    <div class="relative h-56 flex items-center justify-center">
                        <canvas id="allocationChart"></canvas>
                    </div>
                </div>

                
                <div class="premium-card bg-slate-900/40 p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-sm font-bold text-slate-200">Custo vs Valor Atual</h2>
                        <span class="custom-badge glass-glow-emerald text-[10px]">Comparação</span>
                    </div>
                    <div class="relative h-56">
                        <canvas id="costValueChart"></canvas>
                    </div>
                </div>
            </div>

        </div>
    <?php endif; ?>

    
    <div id="modal-add-investment" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-add-investment').classList.add('hidden')"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-5">Novo Ativo</h3>
            <form method="POST" action="<?php echo e(route('investments.store')); ?>" class="space-y-4">
                <?php echo csrf_field(); ?>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Nome *</label>
                    <input type="text" name="name" required placeholder="Ex: iShares S&P 500 UCITS ETF"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Ticker</label>
                        <input type="text" name="ticker" placeholder="Ex: CSPX"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                        <select name="type" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="etf">ETF</option>
                            <option value="stock">Ação</option>
                            <option value="bond">Obrigação</option>
                            <option value="crypto">Cripto</option>
                            <option value="ppr">PPR</option>
                            <option value="other">Outro</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Moeda *</label>
                        <input type="text" name="currency" required value="EUR" maxlength="3"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Unidades Detidas</label>
                        <input type="number" name="units" step="0.000001" min="0" placeholder="Ex: 1"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Preço Médio / Custo Unitário (€)</label>
                        <input type="number" name="avg_buy_price" step="0.0001" min="0" placeholder="Ex: 500.00"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Preço Atual (€)</label>
                        <input type="number" name="current_price" step="0.0001" min="0" placeholder="Opcional (igual ao custo)"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Taxa de Juro / Rendimento Anual (%)</label>
                        <input type="number" name="interest_rate" step="0.01" min="0" max="100" placeholder="Ex: 1.35"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('modal-add-investment').classList.add('hidden')"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Criar Ativo</button>
                </div>
            </form>
        </div>
    </div>

    
    <div id="modal-import-csv" 
         class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto"
         x-data="{ 
            broker: 'xtb', 
            showGuide: true,
            fileName: ''
         }">
        <div class="fixed inset-0 bg-black/75 backdrop-blur-sm transition-opacity" onclick="document.getElementById('modal-import-csv').classList.add('hidden')"></div>
        <div class="relative w-full max-w-lg premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10 my-8">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-100 premium-font-display flex items-center gap-2">
                        <span>📥 Importar Transações</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-teal-500/10 text-teal-400 border border-teal-500/20 font-sans font-medium">CSV</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">Carregue o extrato exportado da sua corretora para atualizar o seu portfólio.</p>
                </div>
                <button type="button" onclick="document.getElementById('modal-import-csv').classList.add('hidden')" class="text-slate-400 hover:text-slate-200 p-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="<?php echo e(route('investments.import')); ?>" enctype="multipart/form-data" class="space-y-4">
                <?php echo csrf_field(); ?>
                
                
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Corretora / Plataforma *</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <button type="button" 
                                @click="broker = 'xtb'" 
                                :class="broker === 'xtb' ? 'bg-teal-500/20 border-teal-500 text-teal-300 font-semibold shadow-sm shadow-teal-500/10' : 'bg-slate-950/60 border-[var(--border-glass)] text-slate-400 hover:text-slate-200'"
                                class="px-3 py-2 rounded-xl border text-xs text-center transition-all flex flex-col items-center gap-1">
                            <span class="text-sm">📈</span>
                            <span>XTB</span>
                        </button>
                        <button type="button" 
                                @click="broker = 'degiro'" 
                                :class="broker === 'degiro' ? 'bg-teal-500/20 border-teal-500 text-teal-300 font-semibold shadow-sm shadow-teal-500/10' : 'bg-slate-950/60 border-[var(--border-glass)] text-slate-400 hover:text-slate-200'"
                                class="px-3 py-2 rounded-xl border text-xs text-center transition-all flex flex-col items-center gap-1">
                            <span class="text-sm">🏛️</span>
                            <span>DEGIRO</span>
                        </button>
                        <button type="button" 
                                @click="broker = 'coinbase'" 
                                :class="broker === 'coinbase' ? 'bg-teal-500/20 border-teal-500 text-teal-300 font-semibold shadow-sm shadow-teal-500/10' : 'bg-slate-950/60 border-[var(--border-glass)] text-slate-400 hover:text-slate-200'"
                                class="px-3 py-2 rounded-xl border text-xs text-center transition-all flex flex-col items-center gap-1">
                            <span class="text-sm">🪙</span>
                            <span>Coinbase</span>
                        </button>
                        <button type="button" 
                                @click="broker = 'revolut'" 
                                :class="broker === 'revolut' ? 'bg-teal-500/20 border-teal-500 text-teal-300 font-semibold shadow-sm shadow-teal-500/10' : 'bg-slate-950/60 border-[var(--border-glass)] text-slate-400 hover:text-slate-200'"
                                class="px-3 py-2 rounded-xl border text-xs text-center transition-all flex flex-col items-center gap-1">
                            <span class="text-sm">💳</span>
                            <span>Revolut</span>
                        </button>
                    </div>
                    <input type="hidden" name="broker" :value="broker">
                </div>

                
                <div class="rounded-xl border border-teal-500/20 bg-slate-950/70 p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2 text-xs font-bold text-teal-400">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span x-text="broker === 'xtb' ? 'Como exportar o extrato da XTB (xStation 5):' : (broker === 'degiro' ? 'Como exportar o extrato da DEGIRO:' : (broker === 'coinbase' ? 'Como exportar o extrato da Coinbase:' : 'Como exportar o extrato da Revolut:'))"></span>
                        </div>
                        <button type="button" @click="showGuide = !showGuide" class="text-[10px] text-slate-400 hover:text-slate-200 underline">
                            <span x-text="showGuide ? 'Ocultar' : 'Ver passos'"></span>
                        </button>
                    </div>

                    <div x-show="showGuide" x-transition class="text-[11px] text-slate-300 space-y-2 pt-1">
                        
                        <div x-show="broker === 'xtb'" class="space-y-1.5">
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">1</span>
                                <div>Aceda à plataforma web <strong class="text-slate-100">xStation 5</strong> da XTB (<span class="font-mono text-[10px] text-teal-300">xstation5.xtb.com</span>) ou app desktop.</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">2</span>
                                <div>No painel inferior:
                                    <ul class="list-disc list-inside mt-0.5 space-y-0.5 text-slate-400">
                                        <li>Para importar os seus <strong class="text-slate-200">ativos atuais</strong> em carteira: clique em <strong class="text-teal-300">"Posições Abertas"</strong>.</li>
                                        <li>Para importar o histórico completo: clique em <strong class="text-slate-200">"Histórico"</strong> → <strong class="text-teal-300">"Histórico de Ordens"</strong> (ou "Posições Fechadas" se já vendeu).</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">3</span>
                                <div>Verifique o filtro de tempo no topo da tabela (ex: selecione <strong class="text-slate-200">"Este Ano"</strong> ou defina as datas para incluir quando fez as compras).</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">4</span>
                                <div>Clique com o botão direito na tabela de ordens (ou no ícone de exportação no canto superior da tabela) e escolha <strong class="text-teal-400">Exportar → CSV ou Excel (.xlsx)</strong>.</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">5</span>
                                <div>Carregue o ficheiro obtido (<strong class="text-slate-100">.csv</strong> ou <strong class="text-slate-100">.xlsx</strong>) no campo abaixo.</div>
                            </div>
                        </div>

                        
                        <div x-show="broker === 'degiro'" class="space-y-1.5">
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">1</span>
                                <div>Inicie sessão na sua conta da <strong class="text-slate-100">DEGIRO</strong> no navegador.</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">2</span>
                                <div>Pode exportar de duas formas conforme preferir:
                                    <ul class="list-disc list-inside mt-0.5 space-y-0.5 text-slate-400">
                                        <li><strong class="text-teal-300">Carteira atual:</strong> Vá a <strong class="text-slate-200">"Carteira"</strong> e clique em <strong class="text-teal-300">"Exportar"</strong> no topo da tabela → escolha <strong class="text-teal-300">CSV</strong>.</li>
                                        <li><strong class="text-teal-300">Histórico de ordens:</strong> Vá a <strong class="text-slate-200">"Atividade"</strong> → <strong class="text-slate-200">"Transações"</strong>, ajuste o período de datas e clique em <strong class="text-teal-300">"Exportar"</strong>.</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">3</span>
                                <div>Carregue o ficheiro obtido (<strong class="text-slate-100">.csv</strong> ou <strong class="text-slate-100">.xlsx</strong>) no campo abaixo.</div>
                            </div>
                        </div>

                        
                        <div x-show="broker === 'coinbase'" class="space-y-1.5">
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">1</span>
                                <div>Aceda à sua conta na <strong class="text-slate-100">Coinbase</strong> no navegador (<span class="font-mono text-[10px] text-teal-300">coinbase.com</span>).</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">2</span>
                                <div>Clique no seu perfil (canto superior direito) e aceda a <strong class="text-teal-300">"Extratos e Impostos"</strong> (ou vá diretamente a <span class="font-mono text-[10px] text-teal-300">coinbase.com/reports</span>).</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">3</span>
                                <div>Na secção <strong class="text-slate-200">"Relatório de transações"</strong> (Transaction History), clique em <strong class="text-teal-300">"Gerar relatório"</strong>.</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">4</span>
                                <div>Selecione o formato <strong class="text-teal-400">CSV</strong>, escolha o período (ex: <strong class="text-slate-200">"Desde o início"</strong> ou o ano pretendido) e descarregue o ficheiro.</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">5</span>
                                <div>Carregue o ficheiro <strong class="text-slate-100">.csv</strong> abaixo. As compras, vendas e recompensas (staking/earn) de criptoativos serão importadas automaticamente!</div>
                            </div>
                        </div>

                        
                        <div x-show="broker === 'revolut'" class="space-y-1.5">
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">1</span>
                                <div>Abra a app <strong class="text-slate-100">Revolut</strong> e aceda a <strong class="text-slate-100">"Poupanças & Fundos"</strong> (ou "Conta Flexível").</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">2</span>
                                <div>Toque na Conta Flexível (ex: EUR) pretendida.</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">3</span>
                                <div>Toque no botão <strong class="text-slate-100">"..." (Mais)</strong> ou diretamente em <strong class="text-slate-100">"Extrato"</strong>.</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">4</span>
                                <div>Selecione o formato <strong class="text-teal-400">Excel / CSV</strong> e o período que deseja exportar.</div>
                            </div>
                            <div class="flex items-start gap-2">
                                <span class="w-4 h-4 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[10px] font-bold shrink-0 mt-0.5">5</span>
                                <div>Toque em <strong class="text-slate-100">"Gerar"</strong>, guarde o ficheiro e carregue-o aqui.</div>
                            </div>
                        </div>

                        <div class="mt-2 pt-2 border-t border-slate-800 text-[10px] text-slate-400 flex items-center gap-1.5">
                            <span class="text-amber-400">💡</span>
                            <span>Transações já existentes são ignoradas automaticamente, pelo que pode importar sem risco de duplicações.</span>
                        </div>
                    </div>
                </div>

                
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Ficheiro de Extrato (CSV ou Excel) *</label>
                    <input type="file" name="csv_file" required accept=".csv,.txt,.xlsx,.xls"
                           @change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-500/20 file:text-teal-300 hover:file:bg-teal-500/30 file:cursor-pointer">
                    <p x-show="fileName" class="text-[10px] text-teal-400 mt-1 flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span x-text="'Ficheiro selecionado: ' + fileName"></span>
                    </p>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('modal-import-csv').classList.add('hidden')"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Importar Transações</button>
                </div>
            </form>
        </div>
    </div>

    
    <div id="modal-edit-investment" 
         x-data="{
            open: false,
            id: null,
            name: '',
            ticker: '',
            type: 'stock',
            currency: 'EUR',
            units: '',
            avgBuyPrice: '',
            currentPrice: '',
            interestRate: '',

            initEdit(detail) {
                this.id = detail.id;
                this.name = detail.name;
                this.ticker = detail.ticker || '';
                this.type = detail.type;
                this.currency = detail.currency;
                this.units = detail.units;
                this.avgBuyPrice = detail.avg_buy_price;
                this.currentPrice = detail.current_price;
                this.interestRate = detail.interest_rate || '';
                this.open = true;
            }
         }"
         @open-edit-investment-modal.window="initEdit($event.detail)"
         x-show="open"
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 animate-fade-in"
    >
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" @click="open = false"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10 overflow-y-auto max-h-[90vh]">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-4">Editar Ativo</h3>

            <form method="POST" :action="'/investments/' + id" class="space-y-4">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Nome *</label>
                    <input type="text" name="name" required x-model="name" placeholder="Ex: iShares S&P 500"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Ticker</label>
                        <input type="text" name="ticker" x-model="ticker" placeholder="Ex: CSPX"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                        <select name="type" required x-model="type" class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="etf">ETF</option>
                            <option value="stock">Ação</option>
                            <option value="bond">Obrigação</option>
                            <option value="crypto">Cripto</option>
                            <option value="ppr">PPR</option>
                            <option value="other">Outro</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Moeda *</label>
                        <input type="text" name="currency" required x-model="currency" maxlength="3"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Unidades Detidas *</label>
                        <input type="number" name="units" step="0.000001" min="0" required x-model="units" placeholder="Ex: 10"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Preço Médio / Custo Unitário (€) *</label>
                        <input type="number" name="avg_buy_price" step="0.0001" min="0" required x-model="avgBuyPrice" placeholder="Ex: 150.00"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Preço Atual (€) *</label>
                        <input type="number" name="current_price" step="0.0001" min="0" required x-model="currentPrice" placeholder="0.0000"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Taxa de Juro / Rendimento Anual (%)</label>
                        <input type="number" name="interest_rate" step="0.01" min="0" max="100" x-model="interestRate" placeholder="Ex: 1.35"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-[var(--border-glass)]">
                    <button type="button" @click="open = false"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Guardar Alterações</button>
                </div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
    <script>
        const chartData = <?php echo json_encode($charts ?? ['allocation_by_asset' => [], 'allocation_by_type' => [], 'cost_vs_value' => []]) ?>;

        // 1. Allocation Chart (Doughnut)
        const allocCtx = document.getElementById('allocationChart');
        if (allocCtx && chartData.allocation_by_asset && chartData.allocation_by_asset.length > 0) {
            new Chart(allocCtx, {
                type: 'doughnut',
                data: {
                    labels: chartData.allocation_by_asset.map(d => d.label),
                    datasets: [{
                        data: chartData.allocation_by_asset.map(d => d.value),
                        backgroundColor: [
                            'rgba(20, 184, 166, 0.6)',  // teal
                            'rgba(16, 185, 129, 0.6)',  // emerald
                            'rgba(14, 165, 233, 0.6)',  // sky
                            'rgba(245, 158, 11, 0.6)',  // amber
                            'rgba(139, 92, 246, 0.6)',  // violet
                            'rgba(100, 116, 139, 0.6)', // slate
                        ],
                        borderColor: 'rgba(255, 255, 255, 0.05)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: '#94a3b8',
                                font: { size: 9, family: 'Inter' },
                                boxWidth: 10,
                                padding: 10,
                                generateLabels: function(chart) {
                                    const data = chart.data;
                                    if (data.labels.length && data.datasets.length) {
                                        const dataset = data.datasets[0];
                                        const total = dataset.data.reduce((a, b) => a + Number(b), 0);
                                        return data.labels.map((label, i) => {
                                            const val = Number(dataset.data[i]);
                                            const pct = total > 0 ? ((val / total) * 100).toFixed(1) : '0';
                                            return {
                                                text: `${label} (${pct}%)`,
                                                fillStyle: dataset.backgroundColor[i % dataset.backgroundColor.length],
                                                hidden: !chart.getDataVisibility(i),
                                                index: i
                                            };
                                        });
                                    }
                                    return [];
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            borderColor: 'rgba(255,255,255,0.08)',
                            borderWidth: 1,
                            titleColor: '#e2e8f0',
                            bodyColor: '#94a3b8',
                            callbacks: {
                                label: function(ctx) {
                                    const total = ctx.dataset.data.reduce((a, b) => a + Number(b), 0);
                                    const pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : '0';
                                    return ` ${ctx.label}: €${ctx.parsed.toLocaleString('pt-PT', {minimumFractionDigits: 2})} (${pct}%)`;
                                }
                            }
                        }
                    },
                    cutout: '65%'
                }
            });
        } else if (allocCtx) {
            allocCtx.parentNode.innerHTML = '<div class="text-xs text-slate-500 text-center py-10">Sem ativos para mostrar.</div>';
        }

        // 2. Cost vs Value Chart (Bar)
        const costValCtx = document.getElementById('costValueChart');
        if (costValCtx && chartData.cost_vs_value && chartData.cost_vs_value.length > 0) {
            new Chart(costValCtx, {
                type: 'bar',
                data: {
                    labels: chartData.cost_vs_value.map(d => d.label),
                    datasets: [
                        {
                            label: 'Custo Total',
                            data: chartData.cost_vs_value.map(d => d.cost),
                            backgroundColor: 'rgba(100, 116, 139, 0.4)', // slate
                            borderColor: 'rgba(100, 116, 139, 0.7)',
                            borderWidth: 1,
                            borderRadius: 4,
                        },
                        {
                            label: 'Valor Atual',
                            data: chartData.cost_vs_value.map(d => d.value),
                            backgroundColor: 'rgba(20, 184, 166, 0.5)', // teal
                            borderColor: 'rgba(20, 184, 166, 0.8)',
                            borderWidth: 1,
                            borderRadius: 4,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: { color: '#94a3b8', font: { size: 9, family: 'Inter' } }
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
                            ticks: { color: '#64748b', font: { size: 9 } }
                        },
                        y: {
                            grid: { color: 'rgba(255,255,255,0.04)' },
                            ticks: {
                                color: '#64748b',
                                font: { size: 9 },
                                callback: v => '€' + v.toLocaleString('pt-PT')
                            }
                        }
                    }
                }
            });
        }
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/hugolemos/Desktop/dev/finance-control/resources/views/investments/index.blade.php ENDPATH**/ ?>