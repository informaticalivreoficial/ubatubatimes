@section('title', 'Alterar senha')

<div class="mx-auto max-w-3xl py-6">
    <div class="mb-6">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.16em] text-blue-700">
            Segurança da conta
        </span>
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">Alterar senha</h1>
        <p class="mt-1 text-sm text-slate-500">
            Escolha uma senha forte para manter o acesso ao painel administrativo protegido.
        </p>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-4 border-b border-slate-100 bg-slate-50/70 px-6 py-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-cyan-500 text-white shadow-md shadow-blue-600/20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7.5a4.5 4.5 0 10-9 0v3M6 10.5h12a1.5 1.5 0 011.5 1.5v7A1.5 1.5 0 0118 20.5H6A1.5 1.5 0 014.5 19v-7A1.5 1.5 0 016 10.5z" />
                </svg>
            </span>
            <div>
                <p class="text-sm font-bold text-slate-900">{{ auth()->user()->name }}</p>
                <p class="text-xs text-slate-500">{{ auth()->user()->email }}</p>
            </div>
        </div>

        <form wire:submit="updatePassword" class="space-y-5 p-6">
            @if ($saved)
                <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                    <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.5l2 2 4-4.5" />
                        <circle cx="12" cy="12" r="9" />
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-emerald-800">Senha alterada com sucesso.</p>
                        <p class="mt-0.5 text-xs text-emerald-700">Use a nova senha no próximo acesso ao painel.</p>
                    </div>
                </div>
            @endif

            <div>
                <label for="current-password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">
                    Senha atual
                </label>
                <div class="relative" x-data="{ show: false }">
                    <input
                        id="current-password"
                        wire:model="currentPassword"
                        type="password"
                        :type="show ? 'text' : 'password'"
                        autocomplete="current-password"
                        class="w-full rounded-xl border bg-slate-50/70 px-4 py-3 pr-12 text-sm text-slate-900 outline-none transition focus:bg-white focus:ring-4 {{ $errors->has('currentPassword') ? 'border-red-300 focus:border-red-500 focus:ring-red-500/10' : 'border-slate-200 focus:border-blue-500 focus:ring-blue-500/10' }}"
                    >
                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-slate-600"
                        @click="show = !show"
                        :aria-label="show ? 'Ocultar senha' : 'Mostrar senha'"
                        :title="show ? 'Ocultar senha' : 'Mostrar senha'"
                    >
                        <svg x-show="!show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 14.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" />
                        </svg>
                        <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 5.1A9.8 9.8 0 0112 5c6 0 9.5 7 9.5 7a16.5 16.5 0 01-3.2 4.1M6.3 6.5C3.9 8.2 2.5 12 2.5 12s3.5 7 9.5 7c1.6 0 3-.4 4.2-1M9.9 9.9a3 3 0 004.2 4.2" />
                        </svg>
                    </button>
                </div>
                @error('currentPassword')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="new-password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">
                        Nova senha
                    </label>
                    <div class="relative" x-data="{ show: false }">
                        <input
                            id="new-password"
                            wire:model="password"
                            type="password"
                            :type="show ? 'text' : 'password'"
                            autocomplete="new-password"
                            class="w-full rounded-xl border bg-slate-50/70 px-4 py-3 pr-12 text-sm text-slate-900 outline-none transition focus:bg-white focus:ring-4 {{ $errors->has('password') ? 'border-red-300 focus:border-red-500 focus:ring-red-500/10' : 'border-slate-200 focus:border-blue-500 focus:ring-blue-500/10' }}"
                        >
                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-slate-600"
                            @click="show = !show"
                            :aria-label="show ? 'Ocultar senha' : 'Mostrar senha'"
                            :title="show ? 'Ocultar senha' : 'Mostrar senha'"
                        >
                            <svg x-show="!show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" />
                            </svg>
                            <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 5.1A9.8 9.8 0 0112 5c6 0 9.5 7 9.5 7a16.5 16.5 0 01-3.2 4.1M6.3 6.5C3.9 8.2 2.5 12 2.5 12s3.5 7 9.5 7c1.6 0 3-.4 4.2-1M9.9 9.9a3 3 0 004.2 4.2" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="confirm-password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">
                        Confirmar nova senha
                    </label>
                    <div class="relative" x-data="{ show: false }">
                        <input
                            id="confirm-password"
                            wire:model="password_confirmation"
                            type="password"
                            :type="show ? 'text' : 'password'"
                            autocomplete="new-password"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 pr-12 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10"
                        >
                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-slate-600"
                            @click="show = !show"
                            :aria-label="show ? 'Ocultar senha' : 'Mostrar senha'"
                            :title="show ? 'Ocultar senha' : 'Mostrar senha'"
                        >
                            <svg x-show="!show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" />
                            </svg>
                            <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 5.1A9.8 9.8 0 0112 5c6 0 9.5 7 9.5 7a16.5 16.5 0 01-3.2 4.1M6.3 6.5C3.9 8.2 2.5 12 2.5 12s3.5 7 9.5 7c1.6 0 3-.4 4.2-1M9.9 9.9a3 3 0 004.2 4.2" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <p class="text-xs leading-relaxed text-slate-400">
                A senha deve ter no mínimo 8 caracteres, incluindo letras e números. Ao alterá-la, sua sessão continuará ativa.
            </p>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('admin') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Voltar ao painel
                </a>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="updatePassword"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:from-blue-700 hover:to-cyan-600 focus:outline-none focus:ring-4 focus:ring-blue-500/20 disabled:cursor-not-allowed disabled:opacity-70"
                >
                    <span wire:loading.remove wire:target="updatePassword">Salvar nova senha</span>
                    <span wire:loading wire:target="updatePassword" class="flex items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        Salvando...
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>
