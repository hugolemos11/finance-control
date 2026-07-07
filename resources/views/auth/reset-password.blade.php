@extends('layouts.guest')
@section('title', 'Redefinir Password')

@section('content')
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold text-slate-100 premium-font-display">Nova Password</h1>
        <p class="text-sm text-slate-400 mt-1">Escolha uma nova password segura.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autofocus
                   class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm
                          focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                          @error('email') border-rose-500/60 @enderror">
            @error('email') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nova Password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Mínimo 8 caracteres"
                   class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm placeholder-slate-600
                          focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                          @error('password') border-rose-500/60 @enderror">
            @error('password') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Confirmar Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Repita a password"
                   class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm placeholder-slate-600
                          focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors">
        </div>

        <button type="submit" class="custom-btn custom-btn-primary w-full justify-center py-3 text-sm font-semibold">
            Redefinir Password
        </button>
    </form>
@endsection
