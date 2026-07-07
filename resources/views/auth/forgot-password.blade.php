@extends('layouts.guest')
@section('title', 'Recuperar Password')

@section('content')
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold text-slate-100 premium-font-display">Recuperar Password</h1>
        <p class="text-sm text-slate-400 mt-1">Introduza o seu email para receber o link de recuperação.</p>
    </div>

    @if ($status)
        <div class="mb-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ $status }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Email</label>
            <input
                id="email" type="email" name="email"
                value="{{ old('email') }}" required autofocus
                placeholder="o.seu@email.com"
                class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm placeholder-slate-600
                       focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                       @error('email') border-rose-500/60 @enderror"
            >
            @error('email')
                <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="custom-btn custom-btn-primary w-full justify-center py-3 text-sm font-semibold">
            Enviar link de recuperação
        </button>
    </form>

    <div class="mt-6 text-center">
        <a href="{{ route('login') }}" class="text-xs text-[var(--color-primary)] hover:text-teal-300 transition-colors">
            ← Voltar ao login
        </a>
    </div>
@endsection
