<!DOCTYPE html>
<html lang="pt" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Finance Monitor - A sua Mente Financeira</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS & JS Assets -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter','system-ui','sans-serif'], display: ['Outfit','sans-serif'] } } } }</script>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body class="font-sans antialiased h-full finance-app-container">

    <div class="min-h-screen flex flex-col relative overflow-hidden">
        
        <!-- Glowing background highlights -->
        <div class="absolute top-[-20%] left-[-10%] w-[50%] h-[50%] rounded-full bg-[var(--color-primary-glow)] blur-[120px] pointer-events-none"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-[60%] h-[60%] rounded-full bg-[hsla(4,82%,58%,0.02)] blur-[150px] pointer-events-none"></div>

        <!-- Top Navigation -->
        <header class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between border-b border-[var(--border-glass)]">
            <a href="/" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-teal-500 to-emerald-400 flex items-center justify-center shadow-lg shadow-teal-500/10 ring-1 ring-white/10">
                    <!-- Premium inline SVG Logo -->
                    <svg class="h-6 w-6 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </div>
                <span class="text-lg font-extrabold premium-font-display tracking-widest text-slate-100">
                    FINANCE<span class="text-[var(--color-primary)]">MONITOR</span>
                </span>
            </a>

            @if ($canLogin)
                <nav class="flex items-center gap-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="custom-btn custom-btn-primary">
                            <span>Ir para o Dashboard</span>
                            <span class="ml-1">→</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-300 hover:text-[var(--color-primary)] transition-colors px-3 py-2">
                            Entrar
                        </a>

                        @if ($canRegister)
                            <a href="{{ route('register') }}" class="custom-btn custom-btn-primary py-2 px-4 text-xs">
                                Começar Agora
                            </a>
                        @endif
                    @endauth
                </nav>
            @endif
        </header>

        <!-- Main Content -->
        <main class="relative z-10 flex-1 flex flex-col">
            
            <!-- Hero Section -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-20 lg:pt-24 lg:pb-28 w-full">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">
                    
                    <!-- Hero Texts -->
                    <div class="lg:col-span-6 space-y-6 text-left">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full border border-[var(--border-glass)] bg-slate-900/40 backdrop-blur-md">
                            <span class="w-2 h-2 rounded-full bg-[var(--color-primary)] animate-pulse"></span>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-300">Nova Geração de Gestão de Riqueza</span>
                        </div>

                        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight premium-font-display text-slate-100 leading-[1.05]">
                            A sua vida financeira, <br />
                            <span class="bg-gradient-to-r from-teal-400 to-emerald-300 -webkit-background-clip-text -webkit-text-fill-color-transparent">
                                simplificada e inteligente.
                            </span>
                        </h1>

                        <p class="text-base sm:text-lg text-slate-400 max-w-xl leading-relaxed">
                            Centralize as suas contas bancárias através de Open Banking, controle orçamentos mensais dinâmicos, acompanhe o seu portfólio de investimentos e veja o seu património líquido crescer em tempo real.
                        </p>

                        <div class="flex flex-col sm:flex-row gap-4 pt-4">
                            <a href="{{ route('register') }}" class="custom-btn custom-btn-primary text-center justify-center text-sm font-semibold px-6 py-3">
                                <span>Criar Conta Gratuita</span>
                                <span class="ml-1">→</span>
                            </a>
                            <a href="{{ route('login') }}" class="custom-btn custom-btn-secondary text-center justify-center text-sm font-semibold px-6 py-3">
                                <span>Aceder à Minha Conta</span>
                            </a>
                        </div>

                        <!-- Stats or social proof list -->
                        <div class="grid grid-cols-3 gap-6 pt-10 border-t border-[var(--border-glass)] max-w-md">
                            <div>
                                <div class="text-2xl font-bold text-slate-100 premium-font-display">100%</div>
                                <div class="text-[10px] text-slate-400 uppercase tracking-wider font-semibold">Seguro & Encriptado</div>
                            </div>
                            <div>
                                <div class="text-2xl font-bold text-slate-100 premium-font-display">300+</div>
                                <div class="text-[10px] text-slate-400 uppercase tracking-wider font-semibold">Bancos Europeus</div>
                            </div>
                            <div>
                                <div class="text-2xl font-bold text-slate-100 premium-font-display">0.00€</div>
                                <div class="text-[10px] text-slate-400 uppercase tracking-wider font-semibold">Comissões ocultas</div>
                            </div>
                        </div>
                    </div>

                    <!-- Interactive App Preview Mockup -->
                    <div class="lg:col-span-6 relative">
                        <div class="absolute inset-0 bg-teal-500/10 rounded-[2rem] blur-2xl filter pointer-events-none transform -rotate-6 scale-95"></div>
                        
                        <!-- Main Glass Panel Dashboard Preview -->
                        <div class="relative premium-card border-slate-700/30 bg-slate-900/60 backdrop-blur-xl p-6 shadow-2xl flex flex-col gap-6 ring-1 ring-white/5">
                            
                            <!-- Header Mock -->
                            <div class="flex justify-between items-center pb-4 border-b border-[var(--border-glass)]">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-[var(--color-primary-glow)] flex items-center justify-center text-[var(--color-primary)] font-bold text-xs">
                                        FL
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-slate-200">Francisco Lemos</div>
                                        <div class="text-[9px] text-slate-400">Património Consolidado</div>
                                    </div>
                                </div>
                                <span class="custom-badge glass-glow-teal text-[10px]">Ativo</span>
                            </div>

                            <!-- Net Worth Card Mock -->
                            <div class="grid grid-cols-2 gap-4">
                                <div class="bg-slate-950/40 p-4 rounded-xl border border-white/5">
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Património Líquido</span>
                                    <div class="text-xl font-bold text-emerald-400 mt-1 premium-font-display">
                                        €42 580,40
                                    </div>
                                    <div class="text-[9px] text-slate-400 mt-1">
                                        <span class="text-emerald-400 font-semibold">+4.2%</span> este mês
                                    </div>
                                </div>
                                <div class="bg-slate-950/40 p-4 rounded-xl border border-white/5">
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Investido</span>
                                    <div class="text-xl font-bold text-teal-400 mt-1 premium-font-display">
                                        €18 250,00
                                    </div>
                                    <div class="text-[9px] text-slate-400 mt-1">
                                        3 Ativos em tempo real
                                    </div>
                                </div>
                            </div>

                            <!-- Interactive Budget Bar Mock -->
                            <div class="space-y-2">
                                <div class="flex justify-between text-xs font-semibold">
                                    <span class="flex items-center gap-1.5 text-slate-300">
                                        <span>🛒</span>
                                        <span>Supermercados & Alimentação</span>
                                    </span>
                                    <span class="text-slate-400">
                                        €380,00 / <span class="text-slate-200">€500,00</span>
                                    </span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="budget-progress-container flex-1 mt-0">
                                        <div class="budget-progress-bar bg-amber-500" style="width: 76%"></div>
                                    </div>
                                    <span class="custom-badge text-[9px] glass-glow-amber">
                                        76%
                                    </span>
                                </div>
                            </div>

                            <!-- Recent Mock Transactions -->
                            <div class="space-y-3">
                                <div class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Últimos Movimentos Bancários</div>
                                
                                <div class="flex justify-between items-center hover:translate-x-1 transition-transform duration-300">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-7 h-7 rounded-full bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xs">
                                            📈
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-[11px] font-bold text-slate-200 truncate">Dividendo ETF iShares S&P 500</div>
                                            <div class="text-[9px] text-slate-400">DEGIRO • Hoje</div>
                                        </div>
                                    </div>
                                    <div class="text-xs font-bold text-emerald-400 text-right">+42.15€</div>
                                </div>

                                <div class="flex justify-between items-center hover:translate-x-1 transition-transform duration-300">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-7 h-7 rounded-full bg-rose-500/10 text-rose-400 flex items-center justify-center text-xs">
                                            🚗
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-[11px] font-bold text-slate-200 truncate">Abastecimento Galp</div>
                                            <div class="text-[9px] text-slate-400">Novo Banco • Ontem</div>
                                        </div>
                                    </div>
                                    <div class="text-xs font-bold text-rose-400 text-right">-54.80€</div>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </section>

            <!-- Features Grid Section -->
            <section class="border-t border-[var(--border-glass)] py-20 bg-slate-950/30">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    
                    <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
                        <span class="text-xs font-extrabold uppercase tracking-widest text-[var(--color-primary)]">Funcionalidades Principais</span>
                        <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-100 premium-font-display">Concebido para investidores e aforradores exigentes.</h2>
                        <p class="text-slate-400 text-sm sm:text-base">
                            Deixámos para trás as folhas de Excel confusas. Descubra uma experiência desenhada ao detalhe para otimizar a sua literacia financeira.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        
                        <!-- Feature 1: Open Banking -->
                        <div class="premium-card bg-slate-900/40 flex flex-col justify-between hover:-translate-y-2 transition-transform duration-300">
                            <div>
                                <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-teal-500/10 to-teal-400/20 text-teal-400 flex items-center justify-center mb-6 border border-teal-500/20">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                                </div>
                                <h3 class="text-lg font-bold text-slate-100 premium-font-display mb-2">Open Banking Seguro</h3>
                                <p class="text-slate-400 text-xs leading-relaxed">
                                    Sincronize as suas transações automaticamente ligando-se de forma segura e apenas de leitura ao seu banco (CGD, ActivoBank, Millennium, etc.) através do regulado GoCardless.
                                </p>
                            </div>
                        </div>

                        <!-- Feature 2: Orçamentos -->
                        <div class="premium-card bg-slate-900/40 flex flex-col justify-between hover:-translate-y-2 transition-transform duration-300">
                            <div>
                                <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-amber-500/10 to-amber-400/20 text-amber-400 flex items-center justify-center mb-6 border border-amber-500/20">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </div>
                                <h3 class="text-lg font-bold text-slate-100 premium-font-display mb-2">Orçamentos com Alertas</h3>
                                <p class="text-slate-400 text-xs leading-relaxed">
                                    Defina limites máximos de gastos por categoria e acompanhe visualmente o progresso diário através de barras inteligentes que mudam de cor conforme o risco de ultrapassar o teto.
                                </p>
                            </div>
                        </div>

                        <!-- Feature 3: Investimentos -->
                        <div class="premium-card bg-slate-900/40 flex flex-col justify-between hover:-translate-y-2 transition-transform duration-300">
                            <div>
                                <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-emerald-500/10 to-emerald-400/20 text-emerald-400 flex items-center justify-center mb-6 border border-emerald-500/20">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                                </div>
                                <h3 class="text-lg font-bold text-slate-100 premium-font-display mb-2">Controlo de Investimentos</h3>
                                <p class="text-slate-400 text-xs leading-relaxed">
                                    Mapeie o seu portfólio de ações, PPRs, criptoativos e ETFs. Acompanhe o preço médio de compra, a valorização histórica e analise os seus retornos globais consolidados.
                                </p>
                            </div>
                        </div>

                        <!-- Feature 4: Relatórios -->
                        <div class="premium-card bg-slate-900/40 flex flex-col justify-between hover:-translate-y-2 transition-transform duration-300">
                            <div>
                                <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-purple-500/10 to-purple-400/20 text-purple-400 flex items-center justify-center mb-6 border border-purple-500/20">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                                </div>
                                <h3 class="text-lg font-bold text-slate-100 premium-font-display mb-2">Relatórios Consolidados</h3>
                                <p class="text-slate-400 text-xs leading-relaxed">
                                    Analise gráficos interativos de fluxo de caixa mensal (receitas vs. despesas) e acompanhe a evolução do seu património líquido geral no tempo para verificar a sua saúde financeira.
                                </p>
                            </div>
                        </div>

                    </div>
                </div>
            </section>

            <!-- Security Section -->
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 w-full">
                <div class="premium-card bg-gradient-to-r from-teal-950/20 to-emerald-950/20 border-teal-500/20 p-8 sm:p-12 text-center max-w-4xl mx-auto">
                    <div class="w-12 h-12 rounded-full bg-teal-500/10 text-[var(--color-primary)] flex items-center justify-center mx-auto mb-6 border border-teal-500/30">
                        🛡️
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-100 premium-font-display mb-4">A sua segurança está em primeiro lugar.</h2>
                    <p class="text-slate-400 text-sm max-w-2xl mx-auto leading-relaxed">
                        A nossa integração de ligação bancária é **100% de leitura**. Nunca guardamos as suas credenciais bancárias nem temos permissão para realizar qualquer movimento ou transação na sua conta. Os dados são totalmente encriptados ao abrigo das normas de segurança bancária europeia (PSD2).
                    </p>
                </div>
            </section>

        </main>

        <!-- Footer -->
        <footer class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex flex-col sm:flex-row items-center justify-between border-t border-[var(--border-glass)] text-slate-500 text-xs gap-4">
            <div>
                © 2026 Finance Monitor. Todos os direitos reservados.
            </div>
            <div class="flex items-center gap-6">
                <a href="#" class="hover:text-slate-300 transition-colors">Privacidade</a>
                <a href="#" class="hover:text-slate-300 transition-colors">Termos de Utilização</a>
                <a href="#" class="hover:text-slate-300 transition-colors">Apoio ao Cliente</a>
            </div>
            <div class="text-[10px] text-slate-600 font-mono">
                Laravel v{{ $laravelVersion }} (PHP v{{ $phpVersion }})
            </div>
        </footer>

    </div>

</body>
</html>
