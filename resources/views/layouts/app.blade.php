<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Finance Monitor</title>
    <meta name="description" content="@yield('meta_description', 'Gerencie as suas finanças pessoais.')">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
                        display: ['Outfit', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="/css/app.css">
    @stack('styles')
</head>
<body class="font-sans antialiased finance-app-container" x-data="{ sidebarOpen: false }">

    <div class="flex h-screen overflow-hidden">

        {{-- Mobile overlay --}}
        <div
            x-show="sidebarOpen"
            x-transition:enter="transition-opacity ease-linear duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm lg:hidden"
            style="display:none"
        ></div>

        {{-- ====================== SIDEBAR ====================== --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 flex flex-col bg-[var(--bg-card)] border-r border-[var(--border-glass)] transform transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-auto lg:z-auto flex-shrink-0"
        >
            {{-- Logo --}}
            <div class="h-14 flex items-center gap-3 px-4 border-b border-[var(--border-glass)] flex-shrink-0">
                <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-teal-500 to-emerald-400 flex items-center justify-center shadow-lg shadow-teal-500/20 flex-shrink-0">
                    <svg class="h-4 w-4 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </div>
                <span class="text-sm font-extrabold premium-font-display tracking-widest text-slate-100">
                    FINANCE<span class="text-[var(--color-primary)]">MONITOR</span>
                </span>
                <button @click="sidebarOpen = false" class="ml-auto lg:hidden p-1 rounded-lg text-slate-500 hover:text-slate-300 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Nav --}}
            <nav class="flex-1 overflow-y-auto py-3 px-3 space-y-0.5">
                @php
                    $navItems = [
                        ['route' => 'dashboard',          'icon' => 'home',     'label' => 'Dashboard'],
                        ['route' => 'transactions.index', 'icon' => 'exchange', 'label' => 'Transações'],
                        ['route' => 'accounts.index',     'icon' => 'bank',     'label' => 'Contas'],
                        ['route' => 'budgets.index',      'icon' => 'budget',   'label' => 'Orçamentos'],
                        ['route' => 'investments.index',  'icon' => 'chart',    'label' => 'Investimentos'],
                        ['route' => 'debts.index',        'icon' => 'debt',     'label' => 'Dívidas'],
                        ['route' => 'categories.index',   'icon' => 'tag',      'label' => 'Categorias'],
                    ];
                @endphp

                @foreach($navItems as $item)
                    @php $active = request()->routeIs($item['route']); @endphp
                    <a href="{{ route($item['route']) }}"
                       @click="sidebarOpen = false"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200
                              {{ $active
                                 ? 'bg-[var(--color-primary-glow)] text-[var(--color-primary)]'
                                 : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/60' }}">
                        @include('partials.nav-icon', ['icon' => $item['icon'], 'active' => $active])
                        <span>{{ $item['label'] }}</span>
                        @if($active)
                            <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[var(--color-primary)]"></span>
                        @endif
                    </a>
                @endforeach
            </nav>

            {{-- User --}}
            <div class="flex-shrink-0 border-t border-[var(--border-glass)] p-3" x-data="{ open: false }">
                <button @click="open = !open"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-slate-800/60 transition-colors">
                    <div class="w-7 h-7 rounded-full bg-gradient-to-tr from-teal-500/30 to-emerald-400/20 flex items-center justify-center text-[var(--color-primary)] font-bold text-xs border border-teal-500/30 flex-shrink-0">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                    <div class="flex-1 text-left min-w-0">
                        <div class="text-xs font-semibold text-slate-200 truncate">{{ auth()->user()->name }}</div>
                        <div class="text-[10px] text-slate-500 truncate">{{ auth()->user()->email }}</div>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-500 flex-shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="open" x-transition class="mt-1 space-y-1 pl-2">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs text-slate-400 hover:text-slate-100 hover:bg-slate-800/60 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Perfil & Definições
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            Terminar Sessão
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- ====================== MAIN ====================== --}}
        <div class="flex-1 flex flex-col min-h-0 overflow-hidden">

            {{-- TOP BAR --}}
            <header class="flex-shrink-0 bg-[var(--bg-card)]/90 backdrop-blur-md border-b border-[var(--border-glass)]">
                {{-- Primary row: hamburger + title (+ desktop actions) --}}
                <div class="h-14 flex items-center gap-3 px-4">
                    <button @click="sidebarOpen = true"
                            class="lg:hidden p-1.5 -ml-1 rounded-lg text-slate-400 hover:text-slate-100 hover:bg-slate-800/60 transition-colors flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                        </svg>
                    </button>

                    <h1 class="text-sm font-semibold text-slate-300 flex-1 truncate min-w-0">
                        @yield('page_title', 'Dashboard')
                    </h1>

                    {{-- Desktop: actions in the same row --}}
                    <div class="hidden sm:flex items-center gap-2 flex-shrink-0">
                        @yield('header_actions')
                    </div>
                </div>

                {{-- Mobile: actions in a second row, full width --}}
                @hasSection('header_actions')
                    <div class="sm:hidden flex items-center justify-end gap-2 px-4 pb-3">
                        @yield('header_actions')
                    </div>
                @endif
            </header>

            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-transition
                     x-init="setTimeout(() => show = false, 4000)"
                     class="mx-4 mt-3 flex items-center gap-3 px-4 py-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('warning'))
                <div x-data="{ show: true }" x-show="show" x-transition
                     class="mx-4 mt-3 flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>{{ session('warning') }}</span>
                    </div>
                    <button @click="show = false" class="text-amber-400/70 hover:text-amber-300">✕</button>
                </div>
            @endif
            @if($errors->any())
                <div class="mx-4 mt-3 flex items-start gap-3 px-4 py-2.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
                    <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div class="space-y-0.5">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
                </div>
            @endif

            {{-- Page content --}}
            <main class="flex-1 overflow-y-auto">
                <div class="px-4 sm:px-6 py-4 sm:py-6">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
