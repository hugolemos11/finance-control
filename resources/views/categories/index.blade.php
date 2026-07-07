@extends('layouts.app')
@section('title', 'Categorias')
@section('page_title', 'Categorias')

@section('header_actions')
    <button onclick="document.getElementById('modal-add-category').classList.remove('hidden')"
            class="custom-btn custom-btn-primary text-xs py-1.5 px-3">
        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Nova Categoria
    </button>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left side: Categories list --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="premium-card bg-slate-900/40 p-5">
                <h2 class="text-sm font-bold text-slate-200 mb-4">Categorias Ativas</h2>
                @if(count($categories) === 0)
                    <div class="text-center py-16 text-slate-500">
                        <div class="text-5xl mb-3">🏷️</div>
                        <p class="text-sm font-medium">Sem categorias criadas.</p>
                        <p class="text-xs mt-1 mb-4">Crie categorias para organizar as suas transações.</p>
                        <button onclick="document.getElementById('modal-add-category').classList.remove('hidden')"
                                class="custom-btn custom-btn-primary text-xs py-2 px-4">Criar Primeira Categoria</button>
                    </div>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-4">
                        @foreach($categories as $cat)
                            <div class="premium-card bg-slate-900/40 p-4 flex flex-col items-center gap-2 text-center hover:-translate-y-1 transition-transform duration-200">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center text-xl border"
                                     style="background-color: {{ $cat['color'] }}18; border-color: {{ $cat['color'] }}40; color: {{ $cat['color'] }}">
                                    {{ $cat['icon'] ?? '🏷️' }}
                                </div>
                                <div class="text-xs font-semibold text-slate-200">{{ $cat['name'] }}</div>
                                @if($cat['parent_name'])
                                    <div class="text-[10px] text-slate-500">Sub de: {{ $cat['parent_name'] }}</div>
                                @endif
                                <span class="custom-badge text-[9px] {{ $cat['type'] === 'income' ? 'glass-glow-teal' : ($cat['type'] === 'expense' ? 'bg-rose-500/10 text-rose-400 border-rose-500/30' : 'bg-slate-500/10 text-slate-400 border-slate-500/30') }}">
                                    {{ $cat['type'] === 'income' ? 'Receita' : ($cat['type'] === 'expense' ? 'Despesa' : 'Ambos') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Right side: Auto-Categorization Rules --}}
        <div class="space-y-6">
            <div class="premium-card bg-slate-900/40 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-slate-200">Auto-Categorização</h2>
                    <form method="POST" action="{{ route('categories.rules.defaults') }}">
                        @csrf
                        <button type="submit" class="text-[10px] text-teal-400 hover:text-teal-300 font-semibold transition-colors flex items-center gap-1">
                            🚀 Popular Defaults
                        </button>
                    </form>
                </div>
                <p class="text-xs text-slate-400 mb-4">Regras para classificar automaticamente transações importadas com base em palavras-chave.</p>

                {{-- Add Rule Form --}}
                <form method="POST" action="{{ route('categories.rules.store') }}" class="space-y-3 mb-6 p-4 rounded-xl bg-slate-950/40 border border-white/5">
                    @csrf
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Criar Nova Regra</div>
                    
                    <div>
                        <label class="block text-[9px] uppercase text-slate-500 mb-1">Palavra-chave / Valor *</label>
                        <input type="text" name="value" required placeholder="Ex: McDonald's"
                               class="w-full px-3 py-1.5 rounded-lg bg-slate-950/80 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[9px] uppercase text-slate-500 mb-1">Campo *</label>
                            <select name="field" required class="w-full px-2 py-1.5 rounded-lg bg-slate-950/80 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                <option value="description">Descrição</option>
                                <option value="merchant_name">Comerciante</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[9px] uppercase text-slate-500 mb-1">Operador *</label>
                            <select name="operator" required class="w-full px-2 py-1.5 rounded-lg bg-slate-950/80 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                <option value="contains">Contém</option>
                                <option value="starts_with">Começa com</option>
                                <option value="equals">Igual a</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[9px] uppercase text-slate-500 mb-1">Categoria *</label>
                            <select name="category_id" required class="w-full px-2 py-1.5 rounded-lg bg-slate-950/80 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                                <option value="">-- Selecione --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat['id'] }}">{{ $cat['icon'] }} {{ $cat['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[9px] uppercase text-slate-500 mb-1">Prioridade</label>
                            <input type="number" name="priority" value="10" min="0" max="100" required
                                   class="w-full px-3 py-1.5 rounded-lg bg-slate-950/80 border border-[var(--border-glass)] text-slate-100 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        </div>
                    </div>

                    <button type="submit" class="w-full custom-btn custom-btn-primary text-xs py-1.5 font-semibold">
                        Adicionar Regra
                    </button>
                </form>

                {{-- Rules List --}}
                <div class="space-y-2 max-h-[400px] overflow-y-auto pr-1">
                    @if(count($rules) === 0)
                        <div class="text-center py-6 text-slate-600 text-xs">
                            Nenhuma regra personalizada criada.
                        </div>
                    @else
                        @foreach($rules as $rule)
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-950/20 border border-white/5 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-semibold text-slate-200 truncate">"{{ $rule['value'] }}"</span>
                                        <span class="text-[9px] text-slate-500">({{ $rule['field'] === 'description' ? 'desc' : 'merchant' }})</span>
                                    </div>
                                    <div class="text-[10px] text-slate-500 flex items-center gap-1 mt-0.5">
                                        <span>Atribui:</span>
                                        <span class="text-slate-300">{{ $rule['category_icon'] }} {{ $rule['category_name'] }}</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[9px] font-mono text-slate-600 bg-slate-950/60 px-1.5 py-0.5 rounded border border-white/5" title="Prioridade">
                                        P:{{ $rule['priority'] }}
                                    </span>
                                    <form method="POST" action="{{ route('categories.rules.destroy', $rule['id']) }}" onsubmit="return confirm('Tem a certeza que deseja eliminar esta regra?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-slate-500 hover:text-rose-400 transition-colors p-1" title="Eliminar regra">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>

                {{-- Default rules list display --}}
                @if(count($rules) === 0)
                <div class="mt-4 p-3 rounded-xl border border-teal-500/10 bg-teal-500/5 text-[10px] text-slate-400">
                    <div class="font-bold text-teal-400 mb-1 flex items-center gap-1">💡 Sugestão</div>
                    Clique em <strong>Popular Defaults</strong> para carregar regras automáticas comuns para McDonald's, Uber, Spotify, Netflix, Continente, Pingo Doce, etc.
                </div>
                @endif

            </div>
        </div>
    </div>

    {{-- Add Category Modal --}}
    <div id="modal-add-category" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-add-category').classList.add('hidden')"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-white/10">
            <h3 class="text-base font-bold text-slate-100 premium-font-display mb-5">Nova Categoria</h3>
            <form method="POST" action="{{ route('categories.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Nome *</label>
                    <input type="text" name="name" required placeholder="Ex: Supermercados"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Ícone (emoji)</label>
                        <input type="text" name="icon" placeholder="🛒"
                               class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-center text-lg focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Cor</label>
                        <input type="color" name="color" value="#14b8a6"
                               class="w-full h-9 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] cursor-pointer focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tipo *</label>
                        <select name="type" required class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-200 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                            <option value="expense">Despesa</option>
                            <option value="income">Receita</option>
                            <option value="both">Ambos</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Categoria Pai (opcional)</label>
                    <select name="parent_id" class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-400 text-xs focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                        <option value="">Nenhuma (categoria raiz)</option>
                        @foreach($categories as $cat)
                            @if(!$cat['parent_id'])
                                <option value="{{ $cat['id'] }}">{{ $cat['icon'] }} {{ $cat['name'] }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('modal-add-category').classList.add('hidden')"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="custom-btn custom-btn-primary flex-1 text-xs py-2 font-semibold">Criar Categoria</button>
                </div>
            </form>
        </div>
    </div>
@endsection
