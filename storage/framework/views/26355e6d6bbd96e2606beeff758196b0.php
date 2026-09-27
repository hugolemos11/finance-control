<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Dashboard'); ?> — Finance Monitor</title>
    <meta name="description" content="<?php echo $__env->yieldContent('meta_description', 'Gerencie as suas finanças pessoais.'); ?>">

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
    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body class="font-sans antialiased finance-app-container" x-data="{ sidebarOpen: false }">

    <div class="flex h-screen overflow-hidden">

        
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

        
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 flex flex-col bg-[var(--bg-card)] border-r border-[var(--border-glass)] transform transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-auto lg:z-auto flex-shrink-0"
        >
            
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

            
            <nav class="flex-1 overflow-y-auto py-3 px-3 space-y-0.5">
                <?php
                    $navItems = [
                        ['route' => 'dashboard',          'icon' => 'home',     'label' => 'Dashboard'],
                        ['route' => 'transactions.index', 'icon' => 'exchange', 'label' => 'Transações'],
                        ['route' => 'accounts.index',     'icon' => 'bank',     'label' => 'Contas'],
                        ['route' => 'budgets.index',      'icon' => 'budget',   'label' => 'Orçamentos'],
                        ['route' => 'investments.index',  'icon' => 'chart',    'label' => 'Investimentos'],
                        ['route' => 'debts.index',        'icon' => 'debt',     'label' => 'Dívidas'],
                        ['route' => 'categories.index',   'icon' => 'tag',      'label' => 'Categorias'],
                    ];
                ?>

                <?php $__currentLoopData = $navItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $active = request()->routeIs($item['route']); ?>
                    <a href="<?php echo e(route($item['route'])); ?>"
                       @click="sidebarOpen = false"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-200
                              <?php echo e($active
                                 ? 'bg-[var(--color-primary-glow)] text-[var(--color-primary)]'
                                 : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/60'); ?>">
                        <?php echo $__env->make('partials.nav-icon', ['icon' => $item['icon'], 'active' => $active], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <span><?php echo e($item['label']); ?></span>
                        <?php if($active): ?>
                            <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[var(--color-primary)]"></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </nav>

            
            <div class="flex-shrink-0 border-t border-[var(--border-glass)] p-3" x-data="{ open: false }">
                <button @click="open = !open"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-slate-800/60 transition-colors">
                    <div class="w-7 h-7 rounded-full bg-gradient-to-tr from-teal-500/30 to-emerald-400/20 flex items-center justify-center text-[var(--color-primary)] font-bold text-xs border border-teal-500/30 flex-shrink-0">
                        <?php echo e(strtoupper(substr(auth()->user()->name, 0, 2))); ?>

                    </div>
                    <div class="flex-1 text-left min-w-0">
                        <div class="text-xs font-semibold text-slate-200 truncate"><?php echo e(auth()->user()->name); ?></div>
                        <div class="text-[10px] text-slate-500 truncate"><?php echo e(auth()->user()->email); ?></div>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-500 flex-shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="open" x-transition class="mt-1 space-y-1 pl-2">
                    <a href="<?php echo e(route('profile.edit')); ?>" class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs text-slate-400 hover:text-slate-100 hover:bg-slate-800/60 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Perfil & Definições
                    </a>
                    <form method="POST" action="<?php echo e(route('logout')); ?>">
                        <?php echo csrf_field(); ?>
                        <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            Terminar Sessão
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        
        <div class="flex-1 flex flex-col min-h-0 overflow-hidden">

            
            <header class="flex-shrink-0 bg-[var(--bg-card)]/90 backdrop-blur-md border-b border-[var(--border-glass)]">
                
                <div class="h-14 flex items-center gap-3 px-4">
                    <button @click="sidebarOpen = true"
                            class="lg:hidden p-1.5 -ml-1 rounded-lg text-slate-400 hover:text-slate-100 hover:bg-slate-800/60 transition-colors flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                        </svg>
                    </button>

                    <h1 class="text-sm font-semibold text-slate-300 flex-1 truncate min-w-0">
                        <?php echo $__env->yieldContent('page_title', 'Dashboard'); ?>
                    </h1>

                    
                    <div class="hidden sm:flex items-center gap-2 flex-shrink-0">
                        <?php echo $__env->yieldContent('header_actions'); ?>
                    </div>
                </div>

                
                <?php if (! empty(trim($__env->yieldContent('header_actions')))): ?>
                    <div class="sm:hidden flex items-center justify-end gap-2 px-4 pb-3">
                        <?php echo $__env->yieldContent('header_actions'); ?>
                    </div>
                <?php endif; ?>
            </header>

            <?php if(session('success')): ?>
                <div x-data="{ show: true }" x-show="show" x-transition
                     x-init="setTimeout(() => show = false, 4000)"
                     class="mx-4 mt-3 flex items-center gap-3 px-4 py-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <?php echo e(session('success')); ?>

                </div>
            <?php endif; ?>
            <?php if(session('warning')): ?>
                <div x-data="{ show: true }" x-show="show" x-transition
                     class="mx-4 mt-3 flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span><?php echo e(session('warning')); ?></span>
                    </div>
                    <button @click="show = false" class="text-amber-400/70 hover:text-amber-300">✕</button>
                </div>
            <?php endif; ?>
            <?php if($errors->any()): ?>
                <div class="mx-4 mt-3 flex items-start gap-3 px-4 py-2.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs">
                    <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div class="space-y-0.5"><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><p><?php echo e($e); ?></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
                </div>
            <?php endif; ?>

            
            <main class="flex-1 overflow-y-auto">
                <div class="px-4 sm:px-6 py-4 sm:py-6">
                    <?php echo $__env->yieldContent('content'); ?>
                </div>
            </main>
        </div>
    </div>

    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH /Users/hugolemos/Desktop/dev/finance-control/resources/views/layouts/app.blade.php ENDPATH**/ ?>