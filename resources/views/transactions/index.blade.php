@extends('layouts.app')
@section('title', 'Transações')
@section('page_title', 'Transações')

@section('header_actions')
    @if($transactions->where('is_reconciled', false)->isNotEmpty())
        <form method="POST" action="{{ route('transactions.approve-all', request()->query()) }}" class="inline">
            @csrf
            <button type="submit" class="custom-btn custom-btn-secondary text-xs py-1.5 px-3 mr-2 bg-emerald-500/10 border-emerald-500/20 text-emerald-400 hover:bg-emerald-500/20 transition-all">
                ✓ Aprovar Todos
            </button>
        </form>
    @endif
    <button onclick="document.getElementById('modal-add-transaction').classList.remove('hidden')"
            id="btn-new-transaction"
            class="custom-btn custom-btn-primary text-xs py-1.5 px-3">
        <svg class="w-3.5 h-3.5 mr-1 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Nova Transação
    </button>
@endsection

@section('content')
    {{-- Filters --}}
    <form method="GET" action="{{ route('transactions.index') }}" class="premium-card bg-slate-900/40 p-4 mb-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3">
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Pesquisar..."
                   class="sm:col-span-2 lg:col-span-1 px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">

            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                   class="px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">

            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                   class="px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">

            <select name="type" class="px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                <option value="">Todos os tipos</option>
                <option value="income" {{ ($filters['type'] ?? '') === 'income' ? 'selected' : '' }}>Receita</option>
                <option value="expense" {{ ($filters['type'] ?? '') === 'expense' ? 'selected' : '' }}>Despesa</option>
                <option value="transfer" {{ ($filters['type'] ?? '') === 'transfer' ? 'selected' : '' }}>Transferência</option>
            </select>

            <select name="category_id" class="px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                <option value="">Todas as categorias</option>
                <option value="null" {{ ($filters['category_id'] ?? '') === 'null' ? 'selected' : '' }}>Sem categoria</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat['id'] }}" {{ ($filters['category_id'] ?? '') == $cat['id'] ? 'selected' : '' }}>
                        {{ $cat['icon'] }} {{ $cat['name'] }}
                    </option>
                @endforeach
            </select>

            <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
                <button type="submit" class="custom-btn custom-btn-primary text-xs py-2 px-3 flex-1">Filtrar</button>
                <a href="{{ route('transactions.index') }}" class="custom-btn custom-btn-secondary text-xs py-2 px-3">✕</a>
            </div>
        </div>
    </form>

    {{-- ====================== DESKTOP TABLE (md+) ====================== --}}
    <div class="premium-card bg-slate-900/40 overflow-hidden hidden md:block">
        @if($transactions->isEmpty())
            <div class="text-center py-16 text-slate-500">
                <div class="text-5xl mb-3">💸</div>
                <p class="text-sm font-medium">Sem transações encontradas.</p>
                <p class="text-xs mt-1">Ajuste os filtros ou adicione uma nova transação.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-[var(--border-glass)]">
                            <th class="text-left px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Data</th>
                            <th class="text-left px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Descrição</th>
                            <th class="text-left px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Conta</th>
                            <th class="text-left px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Categoria</th>
                            <th class="text-center px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Estado</th>
                            <th class="text-right px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Valor</th>
                            <th class="text-center px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--border-glass)]">
                        @foreach($transactions as $tx)
                            <tr class="hover:bg-slate-800/30 transition-colors group">
                                <td class="px-4 py-3 text-xs text-slate-400 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($tx->booked_at)->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs font-semibold text-slate-200 truncate max-w-[200px]">
                                        {{ $tx->merchant_name ?? $tx->description }}
                                    </div>
                                    @if($tx->merchant_name && $tx->description !== $tx->merchant_name)
                                        <div class="text-[10px] text-slate-500 truncate max-w-[200px]">{{ $tx->description }}</div>
                                    @endif
                                    @if($tx->debt)
                                        <span class="inline-flex items-center text-[8px] px-1.5 py-0.5 rounded bg-rose-500/10 text-rose-400 border border-rose-500/20 mt-0.5">💳 {{ $tx->debt->name }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-400">{{ $tx->bankAccount->name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    @if($tx->category)
                                        <span class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 rounded-full font-medium"
                                              style="background-color: {{ $tx->category->color }}18; color: {{ $tx->category->color }}">
                                            {{ $tx->category->icon }} {{ $tx->category->name }}
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('transactions.categorise', $tx->id) }}" class="inline-flex">
                                            @csrf
                                            <select name="category_id" onchange="this.form.submit()"
                                                    class="text-[10px] px-2 py-0.5 rounded-lg bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 focus:outline-none focus:border-[var(--color-primary)] cursor-pointer">
                                                <option value="">Sem categoria</option>
                                                @foreach($categories as $cat)
                                                    <option value="{{ $cat['id'] }}">{{ $cat['icon'] }} {{ $cat['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @if($tx->is_reconciled)
                                        <span class="inline-flex items-center gap-1 text-[9px] px-2 py-0.5 rounded-full font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">✓ Aprovada</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[9px] px-2 py-0.5 rounded-full font-medium bg-amber-500/10 text-amber-400 border border-amber-500/20 animate-pulse">⟳ Pendente</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <span class="text-xs font-bold {{ $tx->type === 'income' ? 'text-emerald-400' : ($tx->type === 'expense' ? 'text-rose-400' : 'text-slate-400') }}">
                                        {{ $tx->type === 'income' ? '+' : ($tx->type === 'expense' ? '-' : '') }}€ {{ number_format(abs($tx->amount), 2, ',', '.') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        {{-- Edit --}}
                                        <button type="button" title="Editar transação"
                                                onclick="openEditTransaction({{ json_encode([
                                                    'id' => $tx->id,
                                                    'description' => $tx->description,
                                                    'merchant_name' => $tx->merchant_name,
                                                    'amount' => abs($tx->amount),
                                                    'type' => $tx->type,
                                                    'category_id' => $tx->category_id,
                                                    'booked_at' => \Carbon\Carbon::parse($tx->booked_at)->format('Y-m-d'),
                                                    'notes' => $tx->notes,
                                                ]) }})"
                                                class="text-slate-500 hover:text-amber-400 p-1 rounded hover:bg-amber-500/10 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                        {{-- Approve --}}
                                        @if(!$tx->is_reconciled)
                                            <form method="POST" action="{{ route('transactions.approve', $tx->id) }}">
                                                @csrf
                                                <button type="submit" title="Aprovar transação" class="text-emerald-500 hover:text-emerald-400 p-1 rounded hover:bg-emerald-500/10 transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                </button>
                                            </form>
                                        @endif
                                        {{-- Delete --}}
                                        <form method="POST" action="{{ route('transactions.destroy', $tx->id) }}"
                                              onsubmit="return confirm('Tem a certeza que quer apagar esta transação?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="opacity-0 group-hover:opacity-100 transition-opacity text-slate-600 hover:text-rose-400 p-1 rounded hover:bg-rose-500/10">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($transactions->hasPages())
                <div class="px-4 py-3 border-t border-[var(--border-glass)] flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs text-slate-500">
                        Mostrando {{ $transactions->firstItem() }} a {{ $transactions->lastItem() }} de {{ $transactions->total() }} transações
                    </span>
                    <div class="flex gap-1">
                        @if($transactions->onFirstPage())
                            <span class="px-2 py-1 text-xs rounded-lg text-slate-600 bg-slate-800/30 cursor-not-allowed">‹</span>
                        @else
                            <a href="{{ $transactions->previousPageUrl() }}" class="px-2 py-1 text-xs rounded-lg text-slate-300 hover:bg-slate-800/60 transition-colors">‹</a>
                        @endif
                        @foreach($transactions->getUrlRange(max(1, $transactions->currentPage()-2), min($transactions->lastPage(), $transactions->currentPage()+2)) as $page => $url)
                            <a href="{{ $url }}" class="px-2.5 py-1 text-xs rounded-lg transition-colors {{ $page == $transactions->currentPage() ? 'bg-[var(--color-primary)] text-slate-900 font-bold' : 'text-slate-300 hover:bg-slate-800/60' }}">{{ $page }}</a>
                        @endforeach
                        @if($transactions->hasMorePages())
                            <a href="{{ $transactions->nextPageUrl() }}" class="px-2 py-1 text-xs rounded-lg text-slate-300 hover:bg-slate-800/60 transition-colors">›</a>
                        @else
                            <span class="px-2 py-1 text-xs rounded-lg text-slate-600 bg-slate-800/30 cursor-not-allowed">›</span>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </div>

    {{-- ====================== MOBILE CARDS (< md) ====================== --}}
    <div class="md:hidden space-y-3">
        @if($transactions->isEmpty())
            <div class="premium-card bg-slate-900/40 text-center py-14 text-slate-500">
                <div class="text-5xl mb-3">💸</div>
                <p class="text-sm font-medium">Sem transações encontradas.</p>
                <p class="text-xs mt-1">Ajuste os filtros ou adicione uma nova transação.</p>
            </div>
        @else
            @foreach($transactions as $tx)
                <div class="premium-card bg-slate-900/40 p-4">
                    <div class="flex items-start justify-between gap-3">
                        {{-- Left: icon + info --}}
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <div class="w-9 h-9 flex-shrink-0 rounded-xl flex items-center justify-center text-base
                                {{ $tx->type === 'income' ? 'bg-emerald-500/10 border border-emerald-500/20' : ($tx->type === 'expense' ? 'bg-rose-500/10 border border-rose-500/20' : 'bg-slate-500/10 border border-slate-500/20') }}">
                                @if($tx->category)
                                    <span>{{ $tx->category->icon }}</span>
                                @else
                                    <span>{{ $tx->type === 'income' ? '↑' : ($tx->type === 'expense' ? '↓' : '⇄') }}</span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-200 truncate">
                                    {{ $tx->merchant_name ?? $tx->description }}
                                </div>
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    {{ \Carbon\Carbon::parse($tx->booked_at)->format('d/m/Y') }}
                                    @if($tx->bankAccount) · {{ $tx->bankAccount->name }} @endif
                                </div>
                                {{-- Category pill or inline selector --}}
                                <div class="mt-1.5">
                                    @if($tx->category)
                                        <span class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 rounded-full font-medium"
                                              style="background-color: {{ $tx->category->color }}18; color: {{ $tx->category->color }}">
                                            {{ $tx->category->icon }} {{ $tx->category->name }}
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('transactions.categorise', $tx->id) }}">
                                            @csrf
                                            <select name="category_id" onchange="this.form.submit()"
                                                    class="text-[10px] px-2 py-0.5 rounded-lg bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 focus:outline-none focus:border-[var(--color-primary)] cursor-pointer max-w-full">
                                                <option value="">Sem categoria</option>
                                                @foreach($categories as $cat)
                                                    <option value="{{ $cat['id'] }}">{{ $cat['icon'] }} {{ $cat['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Right: amount + status --}}
                        <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                            <span class="text-sm font-bold {{ $tx->type === 'income' ? 'text-emerald-400' : ($tx->type === 'expense' ? 'text-rose-400' : 'text-slate-400') }}">
                                {{ $tx->type === 'income' ? '+' : ($tx->type === 'expense' ? '-' : '') }}€{{ number_format(abs($tx->amount), 2, ',', '.') }}
                            </span>
                            @if($tx->is_reconciled)
                                <span class="text-[8px] px-1.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">✓ OK</span>
                            @else
                                <span class="text-[8px] px-1.5 py-0.5 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20">⟳</span>
                            @endif
                        </div>
                    </div>

                    {{-- Action row --}}
                    <div class="flex items-center gap-2 mt-3 pt-3 border-t border-white/5">
                        <button type="button"
                                onclick="openEditTransaction({{ json_encode([
                                    'id' => $tx->id,
                                    'description' => $tx->description,
                                    'merchant_name' => $tx->merchant_name,
                                    'amount' => abs($tx->amount),
                                    'type' => $tx->type,
                                    'category_id' => $tx->category_id,
                                    'booked_at' => \Carbon\Carbon::parse($tx->booked_at)->format('Y-m-d'),
                                    'notes' => $tx->notes,
                                ]) }})"
                                class="flex-1 flex items-center justify-center gap-1.5 text-[10px] text-slate-400 hover:text-amber-400 py-1.5 rounded-lg hover:bg-amber-500/10 transition-colors border border-white/5">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Editar
                        </button>
                        @if(!$tx->is_reconciled)
                            <form method="POST" action="{{ route('transactions.approve', $tx->id) }}" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full flex items-center justify-center gap-1.5 text-[10px] text-emerald-400 py-1.5 rounded-lg hover:bg-emerald-500/10 transition-colors border border-emerald-500/20">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    Aprovar
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('transactions.destroy', $tx->id) }}"
                              onsubmit="return confirm('Apagar transação?')" class="flex-1">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-full flex items-center justify-center gap-1.5 text-[10px] text-slate-600 hover:text-rose-400 py-1.5 rounded-lg hover:bg-rose-500/10 transition-colors border border-white/5">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                Apagar
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach

            {{-- Mobile Pagination --}}
            @if($transactions->hasPages())
                <div class="flex items-center justify-between gap-2 py-2">
                    <span class="text-xs text-slate-500">{{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}</span>
                    <div class="flex gap-1">
                        @if(!$transactions->onFirstPage())
                            <a href="{{ $transactions->previousPageUrl() }}" class="px-3 py-1.5 text-xs rounded-lg text-slate-300 bg-slate-800/60 hover:bg-slate-800 transition-colors">‹ Anterior</a>
                        @endif
                        @if($transactions->hasMorePages())
                            <a href="{{ $transactions->nextPageUrl() }}" class="px-3 py-1.5 text-xs rounded-lg text-slate-300 bg-slate-800/60 hover:bg-slate-800 transition-colors">Próximo ›</a>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </div>

    {{-- ====================== ADD TRANSACTION MODAL ====================== --}}
    <div id="modal-add-transaction" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-add-transaction').classList.add('hidden')"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10 max-h-[90vh] overflow-y-auto">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-5">Nova Transação</h3>

            <form method="POST" action="{{ route('transactions.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Conta *</label>
                        <select name="bank_account_id" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            @foreach($accounts as $acc)
                                <option value="{{ $acc['id'] }}">{{ $acc['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                        <select name="type" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="expense">Despesa</option>
                            <option value="income">Receita</option>
                            <option value="transfer">Transferência</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Descrição *</label>
                    <input type="text" name="description" required placeholder="Ex: McDonald's"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    <p class="text-[10px] text-slate-600 mt-1">💡 A categoria será atribuída automaticamente se houver uma regra.</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Valor (€) *</label>
                        <input type="number" name="amount" step="0.01" required placeholder="0.00"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data *</label>
                        <input type="date" name="booked_at" required value="{{ date('Y-m-d') }}"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Categoria</label>
                    <select name="category_id" class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        <option value="">Auto-detetar</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat['id'] }}">{{ $cat['icon'] }} {{ $cat['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('modal-add-transaction').classList.add('hidden')"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ====================== EDIT TRANSACTION MODAL ====================== --}}
    <div id="modal-edit-transaction" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-edit-transaction').classList.add('hidden')"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10 max-h-[90vh] overflow-y-auto">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-5">Editar Transação</h3>

            <form id="form-edit-transaction" method="POST" action="" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                        <select id="edit-type" name="type" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="expense">Despesa</option>
                            <option value="income">Receita</option>
                            <option value="transfer">Transferência</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data *</label>
                        <input type="date" id="edit-booked_at" name="booked_at" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Descrição *</label>
                    <input type="text" id="edit-description" name="description" required
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Valor (€) *</label>
                    <input type="number" id="edit-amount" name="amount" step="0.01" required
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Categoria</label>
                    <select id="edit-category_id" name="category_id" class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        <option value="">Sem categoria</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat['id'] }}">{{ $cat['icon'] }} {{ $cat['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Notas</label>
                    <textarea id="edit-notes" name="notes" rows="2" placeholder="Observações opcionais..."
                              class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors resize-none"></textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('modal-edit-transaction').classList.add('hidden')"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Guardar Alterações</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ====================== SUGGEST RULE MODAL ====================== --}}
    {{-- Auto-opens when user categorizes a transaction --}}
    @if(session('suggest_rule'))
        @php $sr = session('suggest_rule'); @endphp
        <div id="modal-suggest-rule" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-suggest-rule').classList.add('hidden')"></div>
            <div class="relative w-full max-w-sm premium-card bg-slate-900/98 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-teal-500/30 animate-fade-in">

                {{-- Icon + header --}}
                <div class="flex items-start gap-3 mb-4">
                    <div class="w-10 h-10 flex-shrink-0 rounded-xl bg-teal-500/10 border border-teal-500/20 flex items-center justify-center text-xl">
                        🤖
                    </div>
                    <div>
                        <div class="text-sm font-bold text-slate-100">Criar regra automática?</div>
                        <div class="text-xs text-slate-400 mt-0.5">Detetar e categorizar automaticamente no futuro</div>
                    </div>
                </div>

                {{-- Preview --}}
                <div class="rounded-xl bg-slate-950/60 border border-white/5 p-3 mb-5">
                    <div class="text-[10px] uppercase tracking-wider text-slate-500 mb-2">Regra a criar</div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2 py-1 rounded-lg bg-slate-800 border border-white/10 text-slate-300 font-mono">{{ $sr['keyword'] }}</span>
                        <svg class="w-3 h-3 text-teal-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        <span class="font-semibold text-teal-300">{{ $sr['category_icon'] }} {{ $sr['category_name'] }}</span>
                    </div>
                    <div class="text-[10px] text-slate-600 mt-2">
                        Sempre que uma transação <strong class="text-slate-500">contiver</strong> "{{ $sr['keyword'] }}"
                        → categoria "{{ $sr['category_name'] }}"
                    </div>
                </div>

                {{-- Customise keyword --}}
                <form method="POST" action="{{ route('categories.rules.store') }}" id="form-suggest-rule" class="space-y-3">
                    @csrf
                    <input type="hidden" name="category_id" value="{{ $sr['category_id'] }}">
                    <input type="hidden" name="field" value="description">
                    <input type="hidden" name="operator" value="contains">
                    <input type="hidden" name="priority" value="20">

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
                            Palavra-chave a detetar
                        </label>
                        <input type="text" name="value" value="{{ strtolower($sr['keyword']) }}" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-teal-500 transition-colors">
                        <p class="text-[10px] text-slate-600 mt-1">Podes ajustar a palavra-chave antes de guardar.</p>
                    </div>

                    <div class="flex gap-3 pt-1">
                        <button type="button"
                                onclick="document.getElementById('modal-suggest-rule').classList.add('hidden')"
                                class="custom-btn custom-btn-secondary flex-1 text-xs py-2">
                            Não, obrigado
                        </button>
                        <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2 flex items-center justify-center gap-1.5">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Criar Regra
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

@push('scripts')
<script>
function openEditTransaction(tx) {
    document.getElementById('edit-description').value  = tx.description || '';
    document.getElementById('edit-amount').value       = tx.amount || '';
    document.getElementById('edit-type').value         = tx.type || 'expense';
    document.getElementById('edit-booked_at').value    = tx.booked_at || '';
    document.getElementById('edit-notes').value        = tx.notes || '';

    const catSelect = document.getElementById('edit-category_id');
    catSelect.value = tx.category_id || '';

    document.getElementById('form-edit-transaction').action = '/transactions/' + tx.id;
    document.getElementById('modal-edit-transaction').classList.remove('hidden');
}
</script>
@endpush
@endsection
