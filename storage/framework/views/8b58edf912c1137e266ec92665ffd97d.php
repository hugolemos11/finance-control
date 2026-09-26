<?php $__env->startSection('title', 'Dívidas e Passivos'); ?>
<?php $__env->startSection('page_title', 'Dívidas & Passivos'); ?>

<?php $__env->startSection('header_actions'); ?>
    <button onclick="document.getElementById('modal-add-debt').classList.remove('hidden')"
            class="custom-btn custom-btn-primary text-xs py-1.5 px-3">
        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Nova Dívida
    </button>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $totalDebt = collect($debts)->sum('current_balance');
        $totalMonthly = collect($debts)->sum('monthly_payment');
    ?>

    
    <?php if(count($debts) > 0): ?>
    <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="premium-card bg-rose-500/10 border-rose-500/20 p-4">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Total em Dívida</div>
            <div class="text-xl font-bold text-rose-400 premium-font-display">€ <?php echo e(number_format($totalDebt, 2, ',', '.')); ?></div>
        </div>
        <div class="premium-card bg-amber-500/10 border-amber-500/20 p-4">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Prestação Mensal Total</div>
            <div class="text-xl font-bold text-amber-400 premium-font-display">€ <?php echo e(number_format($totalMonthly, 2, ',', '.')); ?></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if(count($debts) === 0): ?>
        <div class="premium-card bg-slate-900/40 text-center py-16 text-slate-500">
            <div class="text-5xl mb-3">💳</div>
            <p class="text-sm font-medium">Sem dívidas registadas.</p>
            <p class="text-xs mt-1 mb-4">Registe os seus créditos, hipotecas ou cartões de crédito.</p>
            <button onclick="document.getElementById('modal-add-debt').classList.remove('hidden')"
                    class="custom-btn custom-btn-primary text-xs py-2 px-4">Registar Primeira Dívida</button>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <?php $__currentLoopData = $debts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $debt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $typeLabels = ['mortgage' => 'Hipoteca', 'car' => 'Crédito Auto', 'personal' => 'Crédito Pessoal', 'credit_card' => 'Cartão de Crédito', 'other' => 'Outro'];
                    $progress = $debt['principal'] > 0 ? min(($debt['current_balance'] / $debt['principal']) * 100, 100) : 0;
                ?>
                <div class="premium-card bg-slate-900/40 p-5">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <div class="text-sm font-bold text-slate-200"><?php echo e($debt['name']); ?></div>
                            <div class="text-[10px] text-slate-500"><?php echo e($typeLabels[$debt['type']] ?? $debt['type']); ?></div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <div class="text-base font-bold text-rose-400">€ <?php echo e(number_format($debt['current_balance'], 2, ',', '.')); ?></div>
                                <div class="text-[10px] text-slate-500">em aberto</div>
                            </div>
                            <button @click="$dispatch('open-edit-modal', { 
                                id: <?php echo e($debt['id']); ?>,
                                name: '<?php echo e(addslashes($debt['name'])); ?>',
                                type: '<?php echo e($debt['type']); ?>',
                                principal: <?php echo e($debt['principal']); ?>,
                                current_balance: <?php echo e($debt['current_balance']); ?>,
                                interest_rate: <?php echo e($debt['interest_rate']); ?>,
                                monthly_payment: <?php echo e($debt['monthly_payment']); ?>,
                                start_date: '<?php echo e($debt['start_date']); ?>',
                                end_date: '<?php echo e($debt['end_date'] ?? ''); ?>',
                                bank_account_id: '<?php echo e($debt['bank_account_id'] ?? ''); ?>'
                            })" 
                                    class="text-slate-500 hover:text-[var(--color-primary)] transition-colors p-1" 
                                    title="Editar dívida">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                            </button>
                            <form action="<?php echo e(route('debts.destroy', $debt['id'])); ?>" method="POST" onsubmit="return confirm('Tem a certeza que deseja eliminar este registo de crédito?')" class="inline">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="text-slate-500 hover:text-rose-400 transition-colors p-1" title="Eliminar dívida">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="budget-progress-container">
                            <div class="budget-progress-bar bg-rose-500 transition-all duration-700" style="width: <?php echo e($progress); ?>%;"></div>
                        </div>
                        <div class="flex justify-between mt-1 text-[10px] text-slate-500">
                            <span>€ <?php echo e(number_format($debt['current_balance'], 0, ',', '.')); ?> em aberto</span>
                            <span>Crédito: € <?php echo e(number_format($debt['principal'], 0, ',', '.')); ?></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center pt-3 border-t border-[var(--border-glass)]">
                        <div>
                            <div class="text-[10px] text-slate-500">Taxa Juro</div>
                            <div class="text-xs font-semibold text-slate-300"><?php echo e(number_format($debt['interest_rate'] * 100, 2)); ?>%</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-500">Prestação</div>
                            <div class="text-xs font-semibold text-slate-300">€ <?php echo e(number_format($debt['monthly_payment'], 2, ',', '.')); ?>/mês</div>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-500">Fim</div>
                            <div class="text-xs font-semibold text-slate-300"><?php echo e($debt['end_date'] ? \Carbon\Carbon::parse($debt['end_date'])->format('M Y') : '—'); ?></div>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-[var(--border-glass)] flex justify-between items-center gap-2">
                        <?php if($debt['end_date']): ?>
                            <button @click="$dispatch('open-amortization-modal', { name: '<?php echo e($debt['name']); ?>', principal: <?php echo e($debt['principal']); ?>, rate: <?php echo e($debt['interest_rate']); ?>, payment: <?php echo e($debt['monthly_payment']); ?>, startDate: '<?php echo e($debt['start_date']); ?>', endDate: '<?php echo e($debt['end_date']); ?>', currentBalance: <?php echo e($debt['current_balance']); ?> })"
                                    class="text-[10px] font-bold text-slate-400 hover:text-slate-200 transition-colors uppercase tracking-wider flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 002 2h2a2 2 0 002-2"/></svg>
                                Plano de Amortização
                            </button>
                        <?php endif; ?>
                        
                        <?php if($debt['current_balance'] > 0): ?>
                            <?php if($debt['paid_this_month']): ?>
                                <button disabled
                                        class="text-[10px] font-bold text-slate-500 cursor-not-allowed uppercase tracking-wider flex items-center gap-1"
                                        title="Já registou o pagamento deste mês">
                                    <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Pago Este Mês
                                </button>
                            <?php else: ?>
                                <button @click="$dispatch('open-pay-modal', { id: <?php echo e($debt['id']); ?>, name: '<?php echo e($debt['name']); ?>', monthlyPayment: <?php echo e($debt['monthly_payment']); ?>, bankAccountId: '<?php echo e($debt['bank_account_id']); ?>' })"
                                        class="text-[10px] font-bold text-[var(--color-primary)] hover:text-teal-300 transition-colors uppercase tracking-wider flex items-center gap-1"
                                        title="Registar o pagamento da prestação deste mês">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Já Paguei Este Mês
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    <div id="modal-add-debt" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
         x-init="
            setTimeout(() => {
                flatpickr($refs.startDateManual, {
                    locale: 'pt',
                    dateFormat: 'Y-m-d',
                    onChange: function(selectedDates, dateStr, instance) {
                        instance.element.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                });
                flatpickr($refs.endDateManual, {
                    locale: 'pt',
                    dateFormat: 'Y-m-d'
                });
                flatpickr($refs.startDateSimulator, {
                    locale: 'pt',
                    dateFormat: 'Y-m-d',
                    onChange: function(selectedDates, dateStr, instance) {
                        instance.element.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                });
            }, 100);
         "
         x-data="{
            mode: 'manual',
            useSimulator: '0',
            calcType: 'rate',
            principal: '',
            monthlyPayment: '',
            duration: '',
            interestRate: '',
            startDate: '<?php echo e(date('Y-m-d')); ?>',
            
            get calculatedRate() {
                let p = parseFloat(this.principal);
                let m = parseFloat(this.monthlyPayment);
                let n = parseInt(this.duration);
                if (!p || !m || !n || m * n <= p) return 0;
                
                let r = ((m * n) / p - 1) / n;
                if (r <= 0) r = 0.01;
                const tolerance = 1e-7;
                for (let i = 0; i < 100; i++) {
                    const pow = Math.pow(1 + r, -n);
                    const f = m * (1 - pow) - p * r;
                    const fPrime = m * n * Math.pow(1 + r, -n - 1) - p;
                    if (Math.abs(fPrime) < 1e-12) break;
                    const nextR = r - f / fPrime;
                    if (nextR <= 0) { r = r / 2; continue; }
                    if (Math.abs(nextR - r) < tolerance) { r = nextR; break; }
                    r = nextR;
                }
                return r * 12;
            },
            
            get calculatedPayment() {
                let p = parseFloat(this.principal);
                let rate = parseFloat(this.interestRate);
                let n = parseInt(this.duration);
                if (!p || isNaN(rate) || !n) return 0;
                
                const r = rate / 12;
                if (r <= 0) return p / n;
                const pow = Math.pow(1 + r, n);
                return p * (r * pow) / (pow - 1);
            },
            
            get endDate() {
                if (!this.startDate || !this.duration) return '';
                let d = new Date(this.startDate);
                d.setMonth(d.getMonth() + parseInt(this.duration));
                return d.toISOString().split('T')[0];
            },
            
            get passedMonths() {
                if (!this.startDate) return 0;
                const start = new Date(this.startDate);
                const today = new Date();
                let months = (today.getFullYear() - start.getFullYear()) * 12 + (today.getMonth() - start.getMonth());
                return Math.max(0, months);
            },
            
            get estimatedBalance() {
                let p = parseFloat(this.principal);
                let n = parseInt(this.duration);
                if (!p || !n) return 0;
                
                let rate = this.calcType === 'rate' ? this.calculatedRate : parseFloat(this.interestRate);
                let m = this.calcType === 'rate' ? parseFloat(this.monthlyPayment) : this.calculatedPayment;
                let passed = this.passedMonths;
                
                if (passed <= 0) return p;
                if (passed >= n) return 0;
                
                const r = rate / 12;
                let balance = p;
                if (r <= 0) {
                    return Math.max(0, p - (m * passed));
                }
                for (let i = 0; i < passed; i++) {
                    const interest = balance * r;
                    const amortization = m - interest;
                    balance -= amortization;
                    if (balance <= 0) return 0;
                }
                return Math.max(0, balance);
            },
            
            get totalPaid() {
                let n = parseInt(this.duration);
                let m = this.calcType === 'rate' ? parseFloat(this.monthlyPayment) : this.calculatedPayment;
                if (!n || !m) return 0;
                return n * m;
            },
            
            get totalInterest() {
                let p = parseFloat(this.principal);
                if (!p) return 0;
                return Math.max(0, this.totalPaid - p);
            }
         }"
    >
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-add-debt').classList.add('hidden')"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10 overflow-y-auto max-h-[90vh]">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-4">Nova Dívida / Passivo</h3>
            
            <!-- Mode Switcher Tabs -->
            <div class="flex border-b border-[var(--border-glass)] mb-5">
                <button type="button" 
                        @click="mode = 'manual'; useSimulator = '0'" 
                        :class="mode === 'manual' ? 'border-b-2 border-[var(--color-primary)] text-[var(--color-primary)] font-semibold' : 'text-slate-400 hover:text-slate-200'"
                        class="flex-1 py-2 text-center text-xs transition-colors">
                    Registo Manual
                </button>
                <button type="button" 
                        @click="mode = 'simulator'; useSimulator = '1'" 
                        :class="mode === 'simulator' ? 'border-b-2 border-[var(--color-primary)] text-[var(--color-primary)] font-semibold' : 'text-slate-400 hover:text-slate-200'"
                        class="flex-1 py-2 text-center text-xs transition-colors">
                    Simulador de Crédito
                </button>
            </div>

            <form method="POST" action="<?php echo e(route('debts.store')); ?>" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="use_simulator" :value="useSimulator">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Nome *</label>
                        <input type="text" name="name" required placeholder="Ex: Hipoteca Casa"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                        <select name="type" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="mortgage">Hipoteca</option>
                            <option value="car">Crédito Auto</option>
                            <option value="personal">Crédito Pessoal</option>
                            <option value="credit_card">Cartão de Crédito</option>
                            <option value="other">Outro</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Conta Bancária Associada</label>
                        <select name="bank_account_id" class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="">Nenhuma</option>
                            <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($account['id']); ?>"><?php echo e($account['name']); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>

                <!-- Manual Mode Fields -->
                <div x-show="mode === 'manual'" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Valor do Crédito (€) *</label>
                            <input type="number" name="principal" step="0.01" min="0.01" :disabled="mode !== 'manual'" :required="mode === 'manual'" placeholder="0.00"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Saldo Atual (€)</label>
                            <input type="number" name="current_balance" step="0.01" min="0" :disabled="mode !== 'manual'" placeholder="Opcional (estimado automaticamente)"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Taxa Juro (ex: 0.035)</label>
                            <input type="number" name="interest_rate" step="0.0001" min="0" max="1" :disabled="mode !== 'manual'" placeholder="Opcional (estimada automaticamente)"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Prestação/Mês (€) *</label>
                            <input type="number" name="monthly_payment" step="0.01" min="0" :disabled="mode !== 'manual'" :required="mode === 'manual'" placeholder="0.00"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data Início *</label>
                            <input type="text" name="start_date" x-ref="startDateManual" x-model="startDate" :disabled="mode !== 'manual'" :required="mode === 'manual'" placeholder="AAAA-MM-DD"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data Fim</label>
                            <input type="text" name="end_date" x-ref="endDateManual" :disabled="mode !== 'manual'" placeholder="AAAA-MM-DD"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                    </div>
                </div>

                <!-- Simulator Mode Fields -->
                <div x-show="mode === 'simulator'" class="space-y-4" style="display: none;">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Valor do Crédito (€) *</label>
                            <input type="number" name="principal" x-model="principal" step="0.01" min="0.01" :disabled="mode !== 'simulator'" :required="mode === 'simulator'" placeholder="Ex: 10000"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Duração (Meses) *</label>
                            <input type="number" name="duration_months" x-model="duration" min="1" :disabled="mode !== 'simulator'" :required="mode === 'simulator'" placeholder="Ex: 48"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo de Cálculo *</label>
                            <select x-model="calcType" class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                <option value="rate">Calcular taxa de juro (inserir Prestação)</option>
                                <option value="payment">Calcular prestação (inserir Taxa Juro)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div x-show="calcType === 'rate'">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Prestação/Mês (€) *</label>
                            <input type="number" name="monthly_payment" x-model="monthlyPayment" step="0.01" min="0.01" :disabled="mode !== 'simulator' || calcType !== 'rate'" :required="mode === 'simulator' && calcType === 'rate'" placeholder="Ex: 250"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                        <div x-show="calcType === 'payment'" style="display: none;">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Taxa Juro Anual (ex: 0.05) *</label>
                            <input type="number" name="interest_rate" x-model="interestRate" step="0.0001" min="0" max="1" :disabled="mode !== 'simulator' || calcType !== 'payment'" :required="mode === 'simulator' && calcType === 'payment'" placeholder="Ex: 0.05"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data Início *</label>
                            <input type="text" name="start_date" x-ref="startDateSimulator" x-model="startDate" :disabled="mode !== 'simulator'" :required="mode === 'simulator'" placeholder="AAAA-MM-DD"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                    </div>

                    <input type="hidden" name="current_balance" :value="estimatedBalance.toFixed(2)" :disabled="mode !== 'simulator'">

                    <!-- Info/Calculations Card -->
                    <div class="p-3.5 rounded-xl bg-slate-950/40 border border-[var(--border-glass)] space-y-2 text-[11px]" x-show="principal && duration">
                        <div class="flex justify-between">
                            <span class="text-slate-500 font-medium">Saldo Atual Estimado:</span>
                            <span class="font-semibold text-rose-400" x-text="'€ ' + estimatedBalance.toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 font-medium">Data Fim Estimada:</span>
                            <span class="font-semibold text-slate-300" x-text="endDate"></span>
                        </div>
                        <div class="flex justify-between" x-show="calcType === 'rate' && calculatedRate > 0">
                            <span class="text-slate-500 font-medium">Taxa Juro Implícita (Nominal Anual):</span>
                            <span class="font-semibold text-[var(--color-primary)]" x-text="(calculatedRate * 100).toFixed(2) + '%'"></span>
                        </div>
                        <div class="flex justify-between" x-show="calcType === 'payment' && calculatedPayment > 0">
                            <span class="text-slate-500 font-medium">Prestação Mensal Estimada:</span>
                            <span class="font-semibold text-[var(--color-primary)]" x-text="'€ ' + calculatedPayment.toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 font-medium">Total a Pagar:</span>
                            <span class="font-semibold text-slate-300" x-text="'€ ' + totalPaid.toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500 font-medium">Total de Juros a Pagar:</span>
                            <span class="font-semibold text-amber-400" x-text="'€ ' + totalInterest.toFixed(2)"></span>
                        </div>
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('modal-add-debt').classList.add('hidden')"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    
    <div id="modal-amortization-plan" 
         x-data="{
            open: false,
            name: '',
            principal: 0,
            rate: 0,
            payment: 0,
            startDate: '',
            endDate: '',
            currentBalance: 0,
            schedule: [],
            
            generateSchedule() {
                if (!this.principal || !this.payment || !this.startDate || !this.endDate) return;
                
                let p = parseFloat(this.principal);
                let m = parseFloat(this.payment);
                let r = parseFloat(this.rate) / 12;
                let start = new Date(this.startDate);
                let end = new Date(this.endDate);
                let balance = p;
                
                let duration = (end.getFullYear() - start.getFullYear()) * 12 + (end.getMonth() - start.getMonth());
                if (duration <= 0) duration = 1;
                
                let schedule = [];
                let today = new Date();
                
                for (let i = 1; i <= duration; i++) {
                    let paymentDate = new Date(start);
                    paymentDate.setMonth(start.getMonth() + i);
                    
                    let interest = balance * r;
                    if (r <= 0) interest = 0;
                    
                    let amortization = m - interest;
                    if (amortization > balance || i === duration) {
                        amortization = balance;
                    }
                    
                    let prevBalance = balance;
                    balance -= amortization;
                    if (balance < 0) balance = 0;
                    
                    let isCurrentMonth = today.getFullYear() === paymentDate.getFullYear() && today.getMonth() === paymentDate.getMonth();
                    
                    schedule.push({
                        monthNum: i,
                        dateStr: paymentDate.toLocaleDateString('pt-PT', { month: 'long', year: 'numeric' }),
                        totalPayment: m,
                        interestPaid: interest,
                        amortized: amortization,
                        remaining: balance,
                        isCurrentMonth: isCurrentMonth
                    });
                    
                    if (balance <= 0) break;
                }
                this.schedule = schedule;
            }
         }"
         @open-amortization-modal.window="
            name = $event.detail.name;
            principal = $event.detail.principal;
            rate = $event.detail.rate;
            payment = $event.detail.payment;
            startDate = $event.detail.startDate;
            endDate = $event.detail.endDate;
            currentBalance = $event.detail.currentBalance;
            generateSchedule();
            open = true;
         "
         x-show="open"
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 animate-fade-in"
    >
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" @click="open = false"></div>
        <div class="relative w-full max-w-2xl premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10 overflow-hidden flex flex-col max-h-[85vh]">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-base font-bold text-slate-100 premium-font-display" x-text="'Plano de Amortização: ' + name"></h3>
                    <p class="text-[10px] text-slate-500 mt-0.5">Projeção mensal de prestações, juros e amortização</p>
                </div>
                <button @click="open = false" class="text-slate-400 hover:text-slate-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            
            <div class="grid grid-cols-4 gap-3 mb-5 p-3 rounded-xl bg-slate-950/40 border border-[var(--border-glass)] text-center">
                <div>
                    <div class="text-[9px] text-slate-500 uppercase tracking-wider font-bold">Capital</div>
                    <div class="text-xs font-semibold text-slate-200" x-text="'€ ' + parseFloat(principal).toLocaleString('pt-PT', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></div>
                </div>
                <div>
                    <div class="text-[9px] text-slate-500 uppercase tracking-wider font-bold">Prestação</div>
                    <div class="text-xs font-semibold text-slate-200" x-text="'€ ' + parseFloat(payment).toLocaleString('pt-PT', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></div>
                </div>
                <div>
                    <div class="text-[9px] text-slate-500 uppercase tracking-wider font-bold">Taxa (TAN)</div>
                    <div class="text-xs font-semibold text-slate-200" x-text="(parseFloat(rate) * 100).toFixed(2) + '%'"></div>
                </div>
                <div>
                    <div class="text-[9px] text-slate-500 uppercase tracking-wider font-bold">Em Aberto</div>
                    <div class="text-xs font-semibold text-[var(--color-primary)]" x-text="'€ ' + parseFloat(currentBalance).toLocaleString('pt-PT', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></div>
                </div>
            </div>
            
            <div class="flex-1 overflow-y-auto premium-table-container pr-1">
                <table class="premium-table">
                    <thead>
                        <tr>
                            <th class="py-2.5 px-3 text-left">Mês</th>
                            <th class="py-2.5 px-3 text-left">Data</th>
                            <th class="py-2.5 px-3 text-right">Prestação</th>
                            <th class="py-2.5 px-3 text-right">Capital</th>
                            <th class="py-2.5 px-3 text-right">Juros</th>
                            <th class="py-2.5 px-3 text-right">Saldo Restante</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in schedule" :key="row.monthNum">
                            <tr :class="row.isCurrentMonth ? 'bg-[var(--color-primary-glow)] border-l-2 border-[var(--color-primary)]' : ''" class="hover:bg-slate-800/20">
                                <td class="py-2 px-3 text-left font-medium text-slate-400" x-text="'#' + row.monthNum"></td>
                                <td class="py-2 px-3 text-left font-medium text-slate-200 capitalize" x-text="row.dateStr"></td>
                                <td class="py-2 px-3 text-right text-slate-300" x-text="'€ ' + row.totalPayment.toLocaleString('pt-PT', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></td>
                                <td class="py-2 px-3 text-right text-emerald-400" x-text="'€ ' + row.amortized.toLocaleString('pt-PT', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></td>
                                <td class="py-2 px-3 text-right text-rose-400" x-text="'€ ' + row.interestPaid.toLocaleString('pt-PT', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></td>
                                <td class="py-2 px-3 text-right font-medium text-slate-200" x-text="'€ ' + row.remaining.toLocaleString('pt-PT', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    
    <div id="modal-pay-debt" 
         x-data="{
            open: false,
            id: null,
            name: '',
            monthlyPayment: 0,
            bankAccountId: '',
            paymentType: 'link', // 'link' or 'manual'
            transactionId: '',
            amount: '',
            bookedAt: '<?php echo e(date('Y-m-d')); ?>',
            
            initPay(detail) {
                this.id = detail.id;
                this.name = detail.name;
                this.monthlyPayment = detail.monthlyPayment;
                this.bankAccountId = detail.bankAccountId || '';
                this.amount = detail.monthlyPayment;
                this.paymentType = 'link';
                this.transactionId = '';
                this.open = true;
                
                // Set flatpickr for manual payment date input
                setTimeout(() => {
                    flatpickr(this.$refs.payBookedAt, {
                        locale: 'pt',
                        dateFormat: 'Y-m-d'
                    });
                }, 50);
            }
         }"
         @open-pay-modal.window="initPay($event.detail)"
         x-show="open"
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 animate-fade-in"
    >
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" @click="open = false"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10 overflow-y-auto max-h-[90vh]">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-4" x-text="'Registar Pagamento: ' + name"></h3>
            
            <form method="POST" :action="'/debts/' + id + '/pay'" class="space-y-4">
                <?php echo csrf_field(); ?>
                
                <!-- Type of Payment Tabs -->
                <div class="flex border-b border-[var(--border-glass)] mb-5">
                    <button type="button" 
                            @click="paymentType = 'link'" 
                            :class="paymentType === 'link' ? 'border-b-2 border-[var(--color-primary)] text-[var(--color-primary)] font-semibold' : 'text-slate-400 hover:text-slate-200'"
                            class="flex-1 py-2 text-center text-xs transition-colors">
                        Associar Despesa Importada
                    </button>
                    <button type="button" 
                            @click="paymentType = 'manual'" 
                            :class="paymentType === 'manual' ? 'border-b-2 border-[var(--color-primary)] text-[var(--color-primary)] font-semibold' : 'text-slate-400 hover:text-slate-200'"
                            class="flex-1 py-2 text-center text-xs transition-colors">
                        Criar Despesa Manual
                    </button>
                </div>
                
                <input type="hidden" name="payment_type" :value="paymentType">

                <!-- Link Mode -->
                <div x-show="paymentType === 'link'" class="space-y-4">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Escolher Despesa Bancária *</label>
                        <select name="transaction_id" :required="paymentType === 'link'" :disabled="paymentType !== 'link'" x-model="transactionId"
                                class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="">-- Selecione uma despesa recente --</option>
                            <?php
                                $groupedTxs = collect($unlinkedTransactions)->groupBy('month_label');
                            ?>
                            <?php $__currentLoopData = $groupedTxs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $monthName => $txs): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <optgroup label="<?php echo e(ucfirst($monthName)); ?>">
                                    <?php $__currentLoopData = $txs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tx): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($tx['id']); ?>">
                                            <?php echo e(\Carbon\Carbon::parse($tx['booked_at'])->format('d M')); ?> — <?php echo e($tx['description']); ?> (-<?php echo e(number_format(abs($tx['amount']), 2, ',', '.')); ?> €) [<?php echo e($tx['account_name']); ?>]
                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </optgroup>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <p class="text-[9px] text-slate-500 mt-2">
                            Apenas surgem despesas bancárias importadas que ainda não estejam associadas a nenhuma dívida.
                        </p>
                    </div>
                </div>

                <!-- Manual Mode -->
                <div x-show="paymentType === 'manual'" class="space-y-4" style="display: none;">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Valor Pago (€) *</label>
                            <input type="number" name="amount" x-model="amount" step="0.01" min="0.01" :required="paymentType === 'manual'" :disabled="paymentType !== 'manual'"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data de Pagamento *</label>
                            <input type="text" name="booked_at" x-ref="payBookedAt" x-model="bookedAt" :required="paymentType === 'manual'" :disabled="paymentType !== 'manual'"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Conta de Origem *</label>
                        <select name="bank_account_id" :required="paymentType === 'manual'" :disabled="paymentType !== 'manual'" x-model="bankAccountId"
                                class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="">-- Selecione a conta --</option>
                            <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $acc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($acc['id']); ?>"><?php echo e($acc['name']); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>

                <div class="flex gap-3 pt-4 border-t border-[var(--border-glass)]">
                    <button type="button" @click="open = false"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Registar</button>
                </div>
            </form>
        </div>
    </div>

    
    <div id="modal-edit-debt" 
         x-data="{
            open: false,
            id: null,
            name: '',
            type: 'mortgage',
            bankAccountId: '',
            principal: '',
            currentBalance: '',
            interestRate: '',
            monthlyPayment: '',
            startDate: '',
            endDate: '',
            
            initEdit(detail) {
                this.id = detail.id;
                this.name = detail.name;
                this.type = detail.type;
                this.bankAccountId = detail.bank_account_id || '';
                this.principal = detail.principal;
                this.currentBalance = detail.current_balance;
                this.interestRate = detail.interest_rate;
                this.monthlyPayment = detail.monthly_payment;
                this.startDate = detail.start_date;
                this.endDate = detail.end_date || '';
                this.open = true;
                
                // Initialize flatpickr on the inputs inside edit modal
                setTimeout(() => {
                    flatpickr(this.$refs.editStartDate, {
                        locale: 'pt',
                        dateFormat: 'Y-m-d',
                        onChange: (selectedDates, dateStr, instance) => {
                            this.startDate = dateStr;
                            instance.element.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    });
                    flatpickr(this.$refs.editEndDate, {
                        locale: 'pt',
                        dateFormat: 'Y-m-d',
                        onChange: (selectedDates, dateStr, instance) => {
                            this.endDate = dateStr;
                            instance.element.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    });
                }, 100);
            }
         }"
         @open-edit-modal.window="initEdit($event.detail)"
         x-show="open"
         style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 animate-fade-in"
    >
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" @click="open = false"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10 overflow-y-auto max-h-[90vh]">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-4">Editar Dívida / Passivo</h3>
            
            <form method="POST" :action="'/debts/' + id" class="space-y-4">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Nome *</label>
                        <input type="text" name="name" required x-model="name" placeholder="Ex: Hipoteca Casa"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                        <select name="type" required x-model="type" class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="mortgage">Hipoteca</option>
                            <option value="car">Crédito Auto</option>
                            <option value="personal">Crédito Pessoal</option>
                            <option value="credit_card">Cartão de Crédito</option>
                            <option value="other">Outro</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Conta Bancária Associada</label>
                        <select name="bank_account_id" x-model="bankAccountId" class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="">Nenhuma</option>
                            <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($account['id']); ?>"><?php echo e($account['name']); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Valor do Crédito (€) *</label>
                        <input type="number" name="principal" step="0.01" min="0.01" required x-model="principal" placeholder="0.00"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Saldo Atual (€) *</label>
                        <input type="number" name="current_balance" step="0.01" min="0" required x-model="currentBalance" placeholder="0.00"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Taxa Juro (ex: 0.035) *</label>
                        <input type="number" name="interest_rate" step="0.0001" min="0" max="1" required x-model="interestRate" placeholder="0.00"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Prestação/Mês (€) *</label>
                        <input type="number" name="monthly_payment" step="0.01" min="0" required x-model="monthlyPayment" placeholder="0.00"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data Início *</label>
                        <input type="text" name="start_date" x-ref="editStartDate" x-model="startDate" required placeholder="AAAA-MM-DD"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data Fim</label>
                        <input type="text" name="end_date" x-ref="editEndDate" x-model="endDate" placeholder="AAAA-MM-DD"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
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

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css">
    <style>
        .flatpickr-calendar {
            background: rgba(15, 23, 42, 0.95) !important;
            backdrop-filter: blur(12px) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 16px !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5), 0 8px 10px -6px rgba(0, 0, 0, 0.5) !important;
        }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange, .flatpickr-day.selected.inRange, .flatpickr-day.startRange.inRange, .flatpickr-day.endRange.inRange, .flatpickr-day.selected:focus, .flatpickr-day.startRange:focus, .flatpickr-day.endRange:focus, .flatpickr-day.selected:hover, .flatpickr-day.startRange:hover, .flatpickr-day.endRange:hover, .flatpickr-day.selected.prevMonthDay, .flatpickr-day.startRange.prevMonthDay, .flatpickr-day.endRange.prevMonthDay, .flatpickr-day.selected.nextMonthDay, .flatpickr-day.startRange.nextMonthDay, .flatpickr-day.endRange.nextMonthDay {
            background: var(--color-primary, #0d9488) !important;
            border-color: var(--color-primary, #0d9488) !important;
        }
        .flatpickr-current-month .numInputWrapper span.arrowUp:after {
            border-bottom-color: #cbd5e1 !important;
        }
        .flatpickr-current-month .numInputWrapper span.arrowDown:after {
            border-top-color: #cbd5e1 !important;
        }
        .flatpickr-day {
            color: #f1f5f9 !important;
        }
        .flatpickr-day.prevMonthDay, .flatpickr-day.nextMonthDay {
            color: #475569 !important;
        }
        .flatpickr-months .flatpickr-month {
            color: #f1f5f9 !important;
        }
        .flatpickr-months .flatpickr-prev-month, .flatpickr-months .flatpickr-next-month {
            color: #f1f5f9 !important;
            fill: #f1f5f9 !important;
        }
        .flatpickr-weekday {
            color: #94a3b8 !important;
        }
    </style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>
<?php $__env->stopPush(); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/hugolemos/Desktop/dev/finance-control/resources/views/debts/index.blade.php ENDPATH**/ ?>