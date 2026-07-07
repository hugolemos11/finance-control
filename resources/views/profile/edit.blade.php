@extends('layouts.app')
@section('title', 'Perfil')
@section('page_title', 'Perfil & Definições')

@section('content')
    <div class="max-w-2xl mx-auto space-y-6">

        {{-- Profile Info --}}
        <div class="premium-card bg-slate-900/40 p-6">
            <h2 class="text-sm font-bold text-slate-200 mb-5">Informação do Perfil</h2>

            @if($mustVerifyEmail && !auth()->user()->email_verified_at)
                <div class="mb-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    O seu email não está verificado.
                    <form method="POST" action="{{ route('verification.send') }}" class="ml-auto">
                        @csrf
                        <button type="submit" class="underline hover:text-amber-300 transition-colors">Reenviar email</button>
                    </form>
                </div>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf @method('PATCH')

                <div>
                    <label for="name" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Nome *</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm
                                  focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                                  @error('name') border-rose-500/60 @enderror">
                    @error('name') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Email *</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm
                                  focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] transition-colors
                                  @error('email') border-rose-500/60 @enderror">
                    @error('email') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="custom-btn custom-btn-primary text-sm py-2.5 px-6">
                    Guardar Alterações
                </button>
            </form>
        </div>

        {{-- Password --}}
        <div class="premium-card bg-slate-900/40 p-6">
            <h2 class="text-sm font-bold text-slate-200 mb-5">Alterar Password</h2>
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf @method('PUT')

                <div>
                    <label for="current_password" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Password Atual</label>
                    <input id="current_password" type="password" name="current_password" autocomplete="current-password"
                           class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm
                                  focus:outline-none focus:border-[var(--color-primary)] transition-colors
                                  @error('current_password', 'updatePassword') border-rose-500/60 @enderror">
                    @error('current_password', 'updatePassword') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Nova Password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password"
                           class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm
                                  focus:outline-none focus:border-[var(--color-primary)] transition-colors
                                  @error('password', 'updatePassword') border-rose-500/60 @enderror">
                    @error('password', 'updatePassword') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Confirmar Nova Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"
                           class="w-full px-4 py-3 rounded-xl bg-slate-950/60 border border-[var(--border-glass)] text-slate-100 text-sm
                                  focus:outline-none focus:border-[var(--color-primary)] transition-colors">
                </div>

                <button type="submit" class="custom-btn custom-btn-primary text-sm py-2.5 px-6">
                    Atualizar Password
                </button>
            </form>
        </div>

        {{-- Delete Account --}}
        <div class="premium-card bg-rose-500/5 border-rose-500/20 p-6">
            <h2 class="text-sm font-bold text-rose-400 mb-2">Eliminar Conta</h2>
            <p class="text-xs text-slate-400 mb-4">Ação irreversível. Todos os seus dados serão permanentemente eliminados.</p>

            <button onclick="document.getElementById('modal-delete-account').classList.remove('hidden')"
                    class="custom-btn bg-rose-500/10 border border-rose-500/30 text-rose-400 hover:bg-rose-500/20 text-xs py-2 px-4">
                Eliminar a minha conta
            </button>
        </div>
    </div>

    {{-- Delete Account Modal --}}
    <div id="modal-delete-account" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="document.getElementById('modal-delete-account').classList.add('hidden')"></div>
        <div class="relative w-full max-w-md premium-card bg-slate-900/95 backdrop-blur-xl p-6 shadow-2xl ring-1 ring-rose-500/20">
            <h3 class="text-base font-bold text-rose-400 premium-font-display mb-2">Eliminar Conta Permanentemente</h3>
            <p class="text-xs text-slate-400 mb-5">Confirme a sua password para continuar. Esta ação não pode ser desfeita.</p>
            <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-4">
                @csrf @method('DELETE')
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">A sua Password</label>
                    <input type="password" name="password" required placeholder="••••••••"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950/60 border border-rose-500/30 text-slate-100 text-xs placeholder-slate-600 focus:outline-none focus:border-rose-500 transition-colors">
                    @error('password', 'userDeletion') <p class="mt-1.5 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('modal-delete-account').classList.add('hidden')"
                            class="custom-btn custom-btn-secondary flex-1 text-xs py-2">Cancelar</button>
                    <button type="submit" class="flex-1 py-2 text-xs font-semibold rounded-xl bg-rose-500/20 border border-rose-500/40 text-rose-400 hover:bg-rose-500/30 transition-colors">
                        Sim, eliminar conta
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
