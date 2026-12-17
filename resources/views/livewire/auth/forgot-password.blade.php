<div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-2xl shadow-slate-900/10 sm:p-9">
    <a href="{{ route('login') }}" class="mb-6 inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>
        Voltar para o login
    </a>

    @if ($sent)
        <div class="text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5v10.5H3.75V6.75z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 7.5l7.5 5.25L19.5 7.5" />
                </svg>
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900">Verifique seu e-mail</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-500">
                Se existir uma conta ativa cadastrada com o e-mail informado, enviaremos um link seguro
                para você criar uma nova senha.
            </p>
            <p class="mt-3 text-xs leading-relaxed text-slate-400">
                O link é válido por 60 minutos. Não encontrou? Confira também a pasta de spam.
            </p>

            <div class="mt-6 flex flex-col gap-2.5">
                <a
                    href="{{ route('login') }}"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:from-blue-700 hover:to-cyan-600"
                >
                    Voltar para o login
                </a>
                <button
                    type="button"
                    wire:click="resetForm"
                    wire:loading.attr="disabled"
                    class="w-full rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                >
                    Usar outro e-mail
                </button>
            </div>
        </div>
    @else
        <div class="mb-7">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-600 to-cyan-500 text-white shadow-lg shadow-blue-600/20">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7.5a4.5 4.5 0 10-9 0v3M6 10.5h12a1.5 1.5 0 011.5 1.5v7A1.5 1.5 0 0118 20.5H6A1.5 1.5 0 014.5 19v-7A1.5 1.5 0 016 10.5z" />
                </svg>
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900">Recuperar senha</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-500">
                Informe o e-mail da sua conta. Enviaremos um link seguro para criar uma nova senha.
            </p>
        </div>

        <form wire:submit="sendResetLink" class="space-y-5">
            <div>
                <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">
                    E-mail cadastrado
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5v10.5H3.75V6.75z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 7.5l7.5 5.25L19.5 7.5" />
                        </svg>
                    </span>
                    <input
                        id="email"
                        wire:model="email"
                        type="email"
                        class="w-full rounded-xl border bg-slate-50/70 py-3 pl-11 pr-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:bg-white focus:ring-4 {{ $errors->has('email') ? 'border-red-300 focus:border-red-500 focus:ring-red-500/10' : 'border-slate-200 focus:border-blue-500 focus:ring-blue-500/10' }}"
                        placeholder="seu@email.com"
                        autocomplete="email"
                        autofocus
                    >
                </div>
                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="sendResetLink"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:from-blue-700 hover:to-cyan-600 focus:outline-none focus:ring-4 focus:ring-blue-500/20 disabled:cursor-not-allowed disabled:opacity-70"
            >
                <span wire:loading.remove wire:target="sendResetLink">Enviar link de recuperação</span>
                <span wire:loading wire:target="sendResetLink" class="flex items-center gap-2">
                    <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    Enviando...
                </span>
            </button>
        </form>

        <div class="mt-6 flex items-start gap-2.5 rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3">
            <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 4.7L2.8 17.5A1.5 1.5 0 004.1 20h15.8a1.5 1.5 0 001.3-2.5L13.7 4.7a2 2 0 00-3.4 0z" />
            </svg>
            <p class="text-xs leading-relaxed text-slate-500">
                Por segurança, não informamos se o e-mail está cadastrado na plataforma.
            </p>
        </div>
    @endif
</div>
