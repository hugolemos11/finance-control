@extends('layouts.guest')
@section('title', 'Verificar Email')

@section('content')
    <div class="text-center space-y-4">
        <div class="w-14 h-14 mx-auto rounded-full bg-teal-500/10 border border-teal-500/30 flex items-center justify-center text-2xl">
            📧
        </div>
        <h1 class="text-xl font-bold text-slate-100 premium-font-display">Verifique o seu email</h1>
        <p class="text-sm text-slate-400 leading-relaxed">
            Enviámos um link de verificação para o seu endereço de email. Por favor verifique a sua caixa de entrada.
        </p>

        @if ($status === 'verification-link-sent')
            <div class="flex items-center gap-2 px-4 py-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-sm text-left">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Novo link de verificação enviado com sucesso.
            </div>
        @endif

        <div class="pt-2 space-y-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="custom-btn custom-btn-primary w-full justify-center py-2.5 text-sm">
                    Reenviar email de verificação
                </button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full text-xs text-slate-500 hover:text-slate-300 transition-colors py-1">
                    Terminar sessão
                </button>
            </form>
        </div>
    </div>
@endsection
