@extends('layouts.guest')
@section('title', 'Confirmar Password')

@section('content')
    <div class="mb-6 text-center">
        <h1 class="text-xl font-bold text-slate-100 premium-font-display">Confirmar Identidade</h1>
        <p class="text-sm text-slate-400 mt-1">Introduza a sua password para continuar.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <div>
            <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••"
                   class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm placeholder-slate-600
                          focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                          @error('password') border-rose-500/60 @enderror">
            @error('password') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="custom-btn custom-btn-primary w-full justify-center py-3 text-sm font-semibold">
            Confirmar
        </button>
    </form>
@endsection
