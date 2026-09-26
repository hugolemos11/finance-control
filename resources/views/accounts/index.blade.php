@extends('layouts.app')
@section('title', 'Contas Bancárias')
@section('page_title', 'Contas Bancárias')

@section('header_actions')
    <button onclick="document.getElementById('modal-add-manual').classList.remove('hidden')"
            class="custom-btn custom-btn-secondary text-xs py-1.5 px-3 mr-2">
        <svg class="w-3.5 h-3.5 mr-1 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Nova Conta
    </button>
    <a href="#connect-bank" onclick="document.getElementById('modal-connect-bank').classList.remove('hidden'); return false;"
       class="custom-btn custom-btn-primary text-xs py-1.5 px-3">
        <svg class="w-3.5 h-3.5 mr-1 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
        Open Banking
    </a>
@endsection

@section('content')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- Accounts list --}}
            <div class="premium-card bg-slate-900/40 p-5">
                <h2 class="text-sm font-bold text-slate-200 mb-4">Contas Ativas</h2>

                @if(count($accounts) === 0)
                    <div class="text-center py-10 text-slate-500">
                        <div class="text-4xl mb-3">🏦</div>
                        <p class="text-sm">Nenhuma conta ligada.</p>
                        <p class="text-xs mt-1">Adicione uma conta manualmente ou ligue o seu banco via Open Banking.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($accounts as $acc)
                            @php
                                $typeIcon = match ($acc['type']) {
                                    'savings' => '🐷',
                                    'wallet' => '👛',
                                    default => '💳',
                                };
                                $typeColor = match ($acc['type']) {
                                    'savings' => 'from-amber-500/20 to-yellow-500/10 border-amber-500/20 text-amber-400',
                                    'wallet' => 'from-purple-500/20 to-violet-500/10 border-purple-500/20 text-purple-400',
                                    default => 'from-teal-500/20 to-emerald-500/10 border-teal-500/20 text-teal-400',
                                };
                            @endphp
                            <div class="rounded-xl bg-slate-950/40 border border-white/5 hover:border-teal-500/20 transition-colors">
                                <div class="flex items-center justify-between p-3 sm:p-4 gap-3">
                                    <div class="flex items-center gap-3 min-w-0 flex-1">
                                        <div class="w-10 h-10 flex-shrink-0 rounded-xl bg-gradient-to-br {{ $typeColor }} flex items-center justify-center text-xl border">
                                            {{ $typeIcon }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-sm font-semibold text-slate-200 truncate">{{ $acc['name'] }}</div>
                                            <div class="text-[10px] text-slate-500 flex flex-wrap items-center gap-x-2">
                                                <span>{{ $acc['bank_name'] }}</span>
                                                <span class="hidden sm:inline">·</span>
                                                <span class="hidden sm:inline">{{ $acc['type_label'] }}</span>
                                                <span>· {{ $acc['balance_updated_at'] }}</span>
                                            </div>
                                            @if($acc['iban'])
                                                <div class="text-[10px] font-mono text-slate-600 truncate">{{ $acc['iban'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <div class="text-right">
                                            <div class="text-sm font-bold {{ $acc['balance'] >= 0 ? 'text-teal-400' : 'text-rose-400' }}">
                                                € {{ number_format($acc['balance'], 2, ',', '.') }}
                                            </div>
                                            <div class="text-[10px] text-slate-500">{{ $acc['currency'] }}</div>
                                        </div>

                                        {{-- Edit button (manual only) --}}
                                        @if($acc['is_manual'])
                                            <button
                                                title="Editar conta"
                                                onclick="openEditAccount({{ json_encode($acc) }})"
                                                class="w-8 h-8 rounded-lg bg-slate-800 border border-white/5 flex items-center justify-center text-slate-400 hover:text-amber-400 hover:border-amber-500/30 hover:bg-amber-500/10 transition-all duration-200">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>
                                        @else
                                            {{-- Sync button (Open Banking) --}}
                                            <form method="POST" action="{{ route('accounts.sync', $acc['id']) }}">
                                                @csrf
                                                <button type="submit"
                                                        title="Forçar sincronização"
                                                        class="w-8 h-8 rounded-lg bg-slate-800 border border-white/5 flex items-center justify-center text-slate-400 hover:text-teal-400 hover:border-teal-500/30 hover:bg-teal-500/10 transition-all duration-200 group">
                                                    <svg class="w-4 h-4 group-hover:rotate-180 transition-transform duration-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif

                                        {{-- Delete button --}}
                                        <form method="POST" action="{{ route('accounts.destroy', $acc['id']) }}" onsubmit="return confirm('Tem a certeza que deseja eliminar esta conta? Todas as transações associadas serão eliminadas permanentemente.')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    title="Eliminar conta"
                                                    class="w-8 h-8 rounded-lg bg-slate-800 border border-white/5 flex items-center justify-center text-slate-400 hover:text-rose-400 hover:border-rose-500/30 hover:bg-rose-500/10 transition-all duration-200">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                {{-- Savings Interest Breakdown --}}
                                @if($acc['type'] === 'savings' && $acc['interest_rate'])
                                    <div class="border-t border-amber-500/10 bg-gradient-to-b from-amber-500/5 to-transparent">
                                        {{-- Header --}}
                                        <div class="flex items-center gap-2 px-3 sm:px-4 pt-3 pb-2">
                                            <span class="text-amber-400 text-sm">📈</span>
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-400/80">
                                                Juros — {{ $acc['interest_rate'] }}% a.a.
                                            </span>
                                            <span class="ml-auto text-[9px] text-slate-600">
                                                @if($acc['start_date_label']) Início: {{ $acc['start_date_label'] }} @endif
                                                @if($acc['maturity_date_label']) → Fim: {{ $acc['maturity_date_label'] }} @endif
                                            </span>
                                        </div>

                                        <div class="px-3 sm:px-4 pb-3 space-y-2">
                                            {{-- Row 1: Already earned --}}
                                            @if($acc['days_elapsed'] > 0)
                                                <div class="rounded-lg bg-slate-900/60 border border-emerald-500/15 p-2.5">
                                                    <div class="flex items-center justify-between mb-1">
                                                        <div class="text-[9px] uppercase tracking-wider text-slate-500 flex items-center gap-1">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block"></span>
                                                            Já ganho ({{ $acc['days_elapsed'] }} dias)
                                                        </div>
                                                        <div class="text-[9px] text-slate-600">desde {{ $acc['start_date_label'] }}</div>
                                                    </div>
                                                    <div class="flex items-baseline gap-3">
                                                        <span class="text-sm font-bold text-emerald-400">+€ {{ number_format($acc['earned_net'], 2, ',', '.') }}</span>
                                                        <span class="text-[9px] text-slate-600">(bruto: €{{ number_format($acc['earned_gross'], 2, ',', '.') }})</span>
                                                    </div>
                                                </div>
                                            @endif

                                            {{-- Row 2: Still to earn --}}
                                            <div class="rounded-lg bg-slate-900/60 border border-amber-500/15 p-2.5">
                                                <div class="flex items-center justify-between mb-1">
                                                    <div class="text-[9px] uppercase tracking-wider text-slate-500 flex items-center gap-1">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 inline-block"></span>
                                                        Ainda por ganhar ({{ $acc['days_to_maturity'] }} dias)
                                                    </div>
                                                    @if($acc['maturity_date_label'])
                                                        <div class="text-[9px] text-slate-600">até {{ $acc['maturity_date_label'] }}</div>
                                                    @endif
                                                </div>
                                                <div class="flex items-baseline gap-3">
                                                    <span class="text-sm font-bold text-amber-300">+€ {{ number_format($acc['projected_net'], 2, ',', '.') }}</span>
                                                    <span class="text-[9px] text-slate-600">(bruto: €{{ number_format($acc['projected_gross'], 2, ',', '.') }})</span>
                                                </div>
                                            </div>

                                            {{-- Progress bar (elapsed vs total) --}}
                                            @if($acc['total_days'] > 0)
                                                @php $pct = min(100, round($acc['days_elapsed'] / $acc['total_days'] * 100)); @endphp
                                                <div class="space-y-0.5">
                                                    <div class="flex justify-between text-[9px] text-slate-600">
                                                        <span>Progresso do plano</span>
                                                        <span>{{ $pct }}%</span>
                                                    </div>
                                                    <div class="h-1 rounded-full bg-slate-800 overflow-hidden">
                                                        <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-amber-400 transition-all duration-700"
                                                             style="width: {{ $pct }}%"></div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif


                                {{-- CSV Import (all accounts) --}}
                                <div class="px-3 sm:px-4 pb-3 border-t border-white/5" x-data="{ open: false }">
                                    <button @click="open = !open" class="text-[10px] text-slate-500 hover:text-slate-300 transition-colors flex items-center gap-1 mt-2">
                                        <svg class="w-3 h-3 transition-transform" :class="open ? 'rotate-90' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        Importar extrato CSV
                                    </button>
                                    <div x-show="open" x-transition class="mt-2">
                                        <form method="POST" action="{{ route('accounts.import', $acc['id']) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <input type="file" name="file" accept=".csv,.txt" required
                                                   class="text-[10px] text-slate-400 file:mr-2 file:py-1 file:px-2 file:rounded-lg file:border-0 file:text-[10px] file:bg-slate-800 file:text-slate-300 hover:file:bg-slate-700 cursor-pointer">
                                            <button type="submit" class="custom-btn custom-btn-secondary text-[10px] py-1 px-2">Importar</button>
                                        </form>
                                        <p class="text-[9px] text-slate-500 mt-1">Formatos suportados: Caixa Geral de Depósitos (Caixadirecta), Millennium bcp e BPI Net em ficheiro .CSV.</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Open Banking Connections --}}
            <div class="premium-card bg-slate-900/40 p-5">
                <h2 class="text-sm font-bold text-slate-200 mb-4">Ligações Open Banking</h2>

                @if(count($connections) === 0)
                    <div class="text-center py-10 text-slate-500">
                        <div class="text-4xl mb-3">🔗</div>
                        <p class="text-sm">Sem ligações bancárias.</p>
                        <p class="text-xs mt-1">Ligue o seu banco via GoCardless/Nordigen.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($connections as $conn)
                            <div class="p-4 rounded-xl bg-slate-950/40 border border-white/5">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <div class="text-sm font-semibold text-slate-200">{{ $conn['institution_name'] }}</div>
                                    <span class="custom-badge {{ $conn['status'] === 'linked' ? 'glass-glow-teal' : 'bg-amber-500/10 text-amber-400 border-amber-500/30' }} text-[10px]">
                                        {{ $conn['status'] }}
                                    </span>
                                </div>
                                <div class="mt-2 text-[10px] text-slate-500 space-y-0.5">
                                    <div>Ligado em: {{ $conn['linked_at'] }}</div>
                                    <div>Token expira: {{ $conn['token_expires_at'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Security note --}}
                <div class="mt-4 p-3 rounded-xl bg-teal-500/5 border border-teal-500/20 text-[10px] text-slate-400 flex items-start gap-2">
                    <span class="text-teal-400 mt-0.5">🛡️</span>
                    <span>Ligação <strong class="text-teal-400">100% de leitura</strong>. Nunca guardamos as suas credenciais bancárias. Cumprimos a norma europeia PSD2.</span>
                </div>
            </div>
        </div>

        {{-- Add Manual Account Modal --}}
        <div id="modal-add-manual" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-add-manual').classList.add('hidden')"></div>
            <div class="relative w-full max-w-sm premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10">
                <h3 class="text-base font-bold text-slate-100 premium-font-display mb-1">Nova Conta Manual</h3>
                <p class="text-xs text-slate-400 mb-5">Conta corrente, poupança ou carteira sem ligação bancária.</p>

                <form method="POST" action="{{ route('accounts.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Nome *</label>
                        <input type="text" name="name" required placeholder="Ex: CGD Plano Poupança"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                            <select name="type" id="add-type" required onchange="toggleSavingsFields('add', this.value)"
                                    class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                <option value="checking">💳 Corrente</option>
                                <option value="savings">🐷 Poupança</option>
                                <option value="wallet">👛 Carteira</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Moeda *</label>
                            <select name="currency" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                <option value="EUR">EUR €</option>
                                <option value="USD">USD $</option>
                                <option value="GBP">GBP £</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Saldo Inicial (€) *</label>
                        <input type="number" name="balance" step="0.01" required placeholder="0.00"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>

                    {{-- Savings-only fields --}}
                    <div id="add-savings-fields" class="hidden space-y-3 p-3 rounded-xl border border-amber-500/20 bg-amber-500/5">
                        <div class="text-[9px] uppercase tracking-wider text-amber-400/80 font-bold">📈 Configuração de Poupança</div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Taxa Anual (%)</label>
                            <input type="number" name="interest_rate" step="0.01" min="0" max="100" placeholder="Ex: 3.50"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data de Início</label>
                                <input type="date" name="start_date"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data de Maturidade</label>
                                <input type="date" name="maturity_date"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            </div>
                        </div>
                        <p class="text-[9px] text-slate-600">Os juros são calculados com retenção de 28% IRS (taxa portuguesa).</p>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="button" onclick="document.getElementById('modal-add-manual').classList.add('hidden')"
                                class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                        <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Criar Conta</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit Manual Account Modal --}}
        <div id="modal-edit-manual" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-edit-manual').classList.add('hidden')"></div>
            <div class="relative w-full max-w-sm premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10">
                <h3 class="text-base font-bold text-slate-100 premium-font-display mb-5">Editar Conta</h3>

                <form id="form-edit-manual" method="POST" action="" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Nome *</label>
                        <input type="text" id="edit-manual-name" name="name" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                            <select id="edit-manual-type" name="type" required onchange="toggleSavingsFields('edit', this.value)"
                                    class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                <option value="checking">💳 Corrente</option>
                                <option value="savings">🐷 Poupança</option>
                                <option value="wallet">👛 Carteira</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Saldo (€) *</label>
                            <input type="number" id="edit-manual-balance" name="balance" step="0.01" required
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                    </div>

                    {{-- Savings-only fields --}}
                    <div id="edit-savings-fields" class="hidden space-y-3 p-3 rounded-xl border border-amber-500/20 bg-amber-500/5">
                        <div class="text-[9px] uppercase tracking-wider text-amber-400/80 font-bold">📈 Configuração de Poupança</div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Taxa Anual (%)</label>
                            <input type="number" id="edit-manual-interest_rate" name="interest_rate" step="0.01" min="0" max="100" placeholder="Ex: 3.50"
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data de Início</label>
                                <input type="date" id="edit-manual-start_date" name="start_date"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Data de Maturidade</label>
                                <input type="date" id="edit-manual-maturity_date" name="maturity_date"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            </div>
                        </div>
                        <p class="text-[9px] text-slate-600">Os juros são calculados com retenção de 28% IRS (taxa portuguesa).</p>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="button" onclick="document.getElementById('modal-edit-manual').classList.add('hidden')"
                                class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                        <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Guardar</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Connect Bank Modal --}}
        <div id="modal-connect-bank" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-connect-bank').classList.add('hidden')"></div>
            <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10">
                <h3 class="text-base font-bold text-slate-100 premium-font-display mb-2">Ligar Banco via Open Banking</h3>
                <p class="text-xs text-slate-400 mb-5">Selecione o seu banco para iniciar a ligação segura via GoCardless.</p>

                <form method="POST" action="{{ route('nordigen.connect') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">País</label>
                        <select name="country" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="PT">Portugal 🇵🇹</option>
                            <option value="ES">Espanha 🇪🇸</option>
                            <option value="FR">França 🇫🇷</option>
                            <option value="DE">Alemanha 🇩🇪</option>
                            <option value="GB">Reino Unido 🇬🇧</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Código do Banco (Institution ID)</label>
                        <input type="text" name="institution_id" placeholder="Ex: CAIXA_GERAL_DEPOSITOS_PT" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        <p class="text-[10px] text-slate-600 mt-1">Encontre o Institution ID no portal GoCardless/Nordigen.</p>
                    </div>
                    <div class="flex gap-3 pt-2">
                        <button type="button" onclick="document.getElementById('modal-connect-bank').classList.add('hidden')"
                                class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                        <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2">Iniciar Ligação</button>
                    </div>
                </form>
            </div>
        </div>

    @push('scripts')
        <script>
        function openEditAccount(acc) {
            document.getElementById('edit-manual-name').value    = acc.name;
            document.getElementById('edit-manual-type').value    = acc.type;
            document.getElementById('edit-manual-balance').value = acc.balance;

            const rateEl    = document.getElementById('edit-manual-interest_rate');
            const startEl   = document.getElementById('edit-manual-start_date');
            const matureEl  = document.getElementById('edit-manual-maturity_date');
            if (rateEl)   rateEl.value   = acc.interest_rate  || '';
            if (startEl)  startEl.value  = acc.start_date     || '';
            if (matureEl) matureEl.value = acc.maturity_date  || '';

            document.getElementById('form-edit-manual').action = '/accounts/' + acc.id;
            document.getElementById('modal-edit-manual').classList.remove('hidden');

            // Show/hide savings panel
            toggleSavingsFields('edit', acc.type);
        }

        function toggleSavingsFields(prefix, type) {
            const panel = document.getElementById(prefix + '-savings-fields');
            if (!panel) return;
            if (type === 'savings') {
                panel.classList.remove('hidden');
            } else {
                panel.classList.add('hidden');
                // Clear values when hidden so they don't submit
                const inputs = panel.querySelectorAll('input');
                inputs.forEach(i => i.value = '');
            }
        }
        </script>
    @endpush
@endsection

