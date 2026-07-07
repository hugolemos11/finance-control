@extends('layouts.guest')
@section('title', 'Entrar')

@section('content')
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold text-slate-100 premium-font-display">Bem-vindo de volta</h1>
        <p class="text-sm text-slate-400 mt-1">Aceda à sua conta Finance Monitor</p>
    </div>

    <!-- Session Status -->
    @if ($status)
        <div class="mb-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ $status }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">
                Email
            </label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                placeholder="o.seu@email.com"
                class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm placeholder-slate-600
                       focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                       @error('email') border-rose-500/60 @enderror"
            >
            @error('email')
                <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">
                    Password
                </label>
                @if ($canResetPassword)
                    <a href="{{ route('password.request') }}" class="text-xs text-[var(--color-primary)] hover:text-teal-300 transition-colors">
                        Esqueceu a password?
                    </a>
                @endif
            </div>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm placeholder-slate-600
                       focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                       @error('password') border-rose-500/60 @enderror"
            >
            @error('password')
                <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <!-- Remember me -->
        <div class="flex items-center gap-2">
            <input id="remember_me" type="checkbox" name="remember"
                   class="w-4 h-4 rounded border-slate-600 bg-slate-950/60 text-[var(--color-primary)] focus:ring-[var(--color-primary)] focus:ring-offset-0">
            <label for="remember_me" class="text-xs text-slate-400 cursor-pointer">Manter sessão iniciada</label>
        </div>

        <button type="submit" id="btn-login"
                class="custom-btn custom-btn-primary w-full justify-center py-3 text-sm font-semibold">
            <span>Entrar na minha conta</span>
            <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </button>
    </form>

    <div class="mt-6 text-center">
        <p class="text-xs text-slate-500">
            Não tem conta?
            <a href="{{ route('register') }}" class="text-[var(--color-primary)] hover:text-teal-300 font-semibold ml-1 transition-colors">
                Criar conta gratuita
            </a>
        </p>
    </div>
@endsection
