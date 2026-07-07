<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autenticação') — Finance Monitor</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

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
</head>
<body class="font-sans antialiased h-full finance-app-container">

    <!-- Glowing background -->
    <div class="fixed inset-0 pointer-events-none overflow-hidden">
        <div class="absolute top-[-20%] left-[-10%] w-[50%] h-[50%] rounded-full bg-[var(--color-primary-glow)] blur-[140px]"></div>
        <div class="absolute bottom-[-20%] right-[-10%] w-[60%] h-[60%] rounded-full bg-[hsla(4,82%,58%,0.02)] blur-[160px]"></div>
    </div>

    <div class="min-h-full flex flex-col items-center justify-center px-4 py-12 relative z-10">

        <!-- Logo -->
        <a href="/" class="flex items-center gap-2.5 mb-8 group">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-teal-500 to-emerald-400 flex items-center justify-center shadow-lg shadow-teal-500/20 ring-1 ring-white/10">
                <svg class="h-5 w-5 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="1" x2="12" y2="23"></line>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
            </div>
            <span class="text-base font-extrabold premium-font-display tracking-widest text-slate-100">
                FINANCE<span class="text-[var(--color-primary)]">MONITOR</span>
            </span>
        </a>

        <!-- Card -->
        <div class="w-full max-w-md premium-card bg-slate-900/70 backdrop-blur-xl p-8 shadow-2xl ring-1 ring-white/5">
            @yield('content')
        </div>

        <!-- Footer -->
        <p class="mt-6 text-[11px] text-slate-600">
            © {{ date('Y') }} Finance Monitor. Todos os direitos reservados.
        </p>
    </div>

</body>
</html>
