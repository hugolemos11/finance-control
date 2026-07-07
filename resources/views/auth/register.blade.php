@extends('layouts.guest')
@section('title', 'Criar Conta')

@section('content')
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold text-slate-100 premium-font-display">Criar conta gratuita</h1>
        <p class="text-sm text-slate-400 mt-1">Comece a controlar as suas finanças hoje</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <!-- Name -->
        <div>
            <label for="name" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nome</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                required
                autofocus
                autocomplete="name"
                placeholder="O seu nome completo"
                class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm placeholder-slate-600
                       focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                       @error('name') border-rose-500/60 @enderror"
            >
            @error('name')
                <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <!-- Email -->
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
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
            <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="Mínimo 8 caracteres"
                class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm placeholder-slate-600
                       focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                       @error('password') border-rose-500/60 @enderror"
            >
            @error('password')
                <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Confirmar Password</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="Repita a password"
                class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm placeholder-slate-600
                       focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                       @error('password_confirmation') border-rose-500/60 @enderror"
            >
            @error('password_confirmation')
                <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" id="btn-register"
                class="custom-btn custom-btn-primary w-full justify-center py-3 text-sm font-semibold">
            <span>Criar conta gratuita</span>
            <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </button>
    </form>

    <div class="mt-6 text-center">
        <p class="text-xs text-slate-500">
            Já tem conta?
            <a href="{{ route('login') }}" class="text-[var(--color-primary)] hover:text-teal-300 font-semibold ml-1 transition-colors">
                Entrar
            </a>
        </p>
    </div>
@endsection
