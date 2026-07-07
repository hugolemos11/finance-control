@extends('layouts.app')
@section('title', 'Orçamentos')
@section('page_title', 'Orçamentos Mensais')

@section('header_actions')
    <button onclick="document.getElementById('modal-add-budget').classList.remove('hidden')"
            class="custom-btn custom-btn-primary text-xs py-1.5 px-3">
        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Novo Orçamento
    </button>
@endsection

@section('content')
    @if(count($budgets) === 0)
        <div class="premium-card bg-slate-900/40 text-center py-16 text-slate-500">
            <div class="text-5xl mb-3">🎯</div>
            <p class="text-sm font-medium">Sem orçamentos definidos.</p>
            <p class="text-xs mt-1 mb-4">Defina limites de gastos por categoria para controlar melhor as suas finanças.</p>
            <button onclick="document.getElementById('modal-add-budget').classList.remove('hidden')"
                    class="custom-btn custom-btn-primary text-xs py-2 px-4">Criar Primeiro Orçamento</button>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($budgets as $budget)
                @php
                    $pct = $budget['percent'];
                    $barColor = $pct >= 100 ? '#f43f5e' : ($pct >= 75 ? '#f59e0b' : '#14b8a6');
                    $badgeClass = $pct >= 100 ? 'bg-rose-500/10 text-rose-400 border-rose-500/30' :
                                  ($pct >= 75 ? 'bg-amber-500/10 text-amber-400 border-amber-500/30' :
                                               'bg-teal-500/10 text-teal-400 border-teal-500/20');
                @endphp
                <div class="premium-card bg-slate-900/40 p-5 flex flex-col gap-4">
                    <div class="flex items-center justify-between">
                        <div class="text-sm font-bold text-slate-200">{{ $budget['category_name'] }}</div>
                        <span class="custom-badge {{ $badgeClass }} text-[10px]">{{ $budget['percent'] }}%</span>
                    </div>

                    <div>
                        <div class="budget-progress-container">
                            <div class="budget-progress-bar transition-all duration-700"
                                 style="width: {{ min($pct, 100) }}%; background-color: {{ $barColor }};"></div>
                        </div>
                        <div class="flex justify-between mt-1.5 text-[10px] text-slate-500">
                            <span>Gasto: <strong class="text-slate-300">€ {{ number_format($budget['spent'] ?? 0, 2, ',', '.') }}</strong></span>
                            <span>Limite: <strong class="text-slate-300">€ {{ number_format($budget['amount'], 2, ',', '.') }}</strong></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[10px] text-slate-500 pt-1 border-t border-[var(--border-glass)]">
                        <span>{{ $budget['period'] === 'monthly' ? 'Mensal' : 'Anual' }} · Início: {{ \Carbon\Carbon::parse($budget['start_date'])->format('d/m/Y') }}</span>
                        <button onclick="openEditBudget({{ json_encode($budget) }})"
                                class="text-slate-600 hover:text-[var(--color-primary)] transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Add Budget Modal --}}
    <div id="modal-add-budget" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-add-budget').classList.add('hidden')"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-5">Novo Orçamento</h3>
            <form method="POST" action="{{ route('budgets.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Categoria *</label>
                    <select name="category_id" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        @foreach($categories as $cat)
                            <option value="{{ $cat['id'] }}">{{ $cat['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Limite (€) *</label>
                        <input type="number" name="amount" step="0.01" min="0.01" required placeholder="0.00"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Período *</label>
                        <select name="period" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="monthly">Mensal</option>
                            <option value="yearly">Anual</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data Início *</label>
                        <input type="date" name="start_date" required value="{{ date('Y-m-01') }}"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data Fim</label>
                        <input type="date" name="end_date"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Alerta em (%) *</label>
                    <input type="number" name="notify_at_percent" min="10" max="100" value="80" required
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('modal-add-budget').classList.add('hidden')"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Budget Modal --}}
    <div id="modal-edit-budget" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-edit-budget').classList.add('hidden')"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-5">Editar Orçamento</h3>
            <form id="edit-budget-form" method="POST" action="" class="space-y-4">
                @csrf @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Limite (€) *</label>
                        <input id="edit-amount" type="number" name="amount" step="0.01" min="0.01" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Período *</label>
                        <select id="edit-period" name="period" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="monthly">Mensal</option>
                            <option value="yearly">Anual</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data Início *</label>
                        <input id="edit-start_date" type="date" name="start_date" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data Fim</label>
                        <input id="edit-end_date" type="date" name="end_date"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Alerta em (%) *</label>
                    <input id="edit-notify_at_percent" type="number" name="notify_at_percent" min="10" max="100" required
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('modal-edit-budget').classList.add('hidden')"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Atualizar</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
function openEditBudget(budget) {
    document.getElementById('edit-budget-form').action = `/budgets/${budget.id}`;
    document.getElementById('edit-amount').value = budget.amount;
    document.getElementById('edit-period').value = budget.period;
    document.getElementById('edit-start_date').value = budget.start_date;
    document.getElementById('edit-end_date').value = budget.end_date ?? '';
    document.getElementById('edit-notify_at_percent').value = budget.notify_at_percent;
    document.getElementById('modal-edit-budget').classList.remove('hidden');
}
</script>
@endpush
