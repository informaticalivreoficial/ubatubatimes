<div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-2xl shadow-slate-900/10 sm:p-9">
    @if (! $showCodeForm)
        <div class="mb-7">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.16em] text-blue-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7.5a4.5 4.5 0 10-9 0v3M6 10.5h12a1.5 1.5 0 011.5 1.5v7A1.5 1.5 0 0118 20.5H6A1.5 1.5 0 014.5 19v-7A1.5 1.5 0 016 10.5z" />
                </svg>
                Acesso restrito
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-[1.75rem]">
                Bem-vindo de volta
            </h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-500">
                Entre com suas credenciais para acessar o painel administrativo.
            </p>
        </div>

        <form wire:submit="login" class="space-y-5">
            <div>
                <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">
                    E-mail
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
                        autocomplete="username"
                        autofocus
                    >
                </div>
                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between gap-3">
                    <label for="password" class="block text-xs font-bold uppercase tracking-wide text-slate-600">
                        Senha
                    </label>
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-blue-600 transition hover:text-blue-700 hover:underline">
                        Esqueci minha senha
                    </a>
                </div>
                <div class="relative" x-data="{ show: false }">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7.5a4.5 4.5 0 10-9 0v3M6 10.5h12a1.5 1.5 0 011.5 1.5v7A1.5 1.5 0 0118 20.5H6A1.5 1.5 0 014.5 19v-7A1.5 1.5 0 016 10.5z" />
                        </svg>
                    </span>
                    <input
                        id="password"
                        wire:model="password"
                        type="password"
                        :type="show ? 'text' : 'password'"
                        class="w-full rounded-xl border bg-slate-50/70 py-3 pl-11 pr-12 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:bg-white focus:ring-4 {{ $errors->has('password') ? 'border-red-300 focus:border-red-500 focus:ring-red-500/10' : 'border-slate-200 focus:border-blue-500 focus:ring-blue-500/10' }}"
                        autocomplete="current-password"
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

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="login"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:from-blue-700 hover:to-cyan-600 focus:outline-none focus:ring-4 focus:ring-blue-500/20 disabled:cursor-not-allowed disabled:opacity-70"
            >
                <span wire:loading.remove wire:target="login">Entrar no painel</span>
                <span wire:loading wire:target="login" class="flex items-center gap-2">
                    <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    Validando acesso...
                </span>
            </button>
        </form>

        <div class="mt-6 flex items-start gap-2.5 rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3">
            <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.4-2.9 8.4-7 9.5C7.9 19.4 5 15.4 5 11V6l7-3z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12l1.7 1.7 3.3-3.4" />
            </svg>
            <p class="text-xs leading-relaxed text-slate-500">
                Depois da senha, enviaremos um código de 6 dígitos para o seu e-mail para confirmar o acesso.
            </p>
        </div>

        <p class="mt-5 text-center text-xs text-slate-500">
            Não possui acesso?
            <a href="{{ route('register') }}" class="font-semibold text-blue-600 transition hover:text-blue-700 hover:underline">
                Solicitar cadastro
            </a>
        </p>
    @else
        <div>
            <button
                type="button"
                wire:click="cancelTwoFactor"
                wire:loading.attr="disabled"
                class="mb-6 inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 transition hover:text-slate-800"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Voltar para o login
            </button>

            <div class="mb-6">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-600 to-cyan-500 text-white shadow-lg shadow-blue-600/20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5v10.5H3.75V6.75z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 7.5l7.5 5.25L19.5 7.5" />
                    </svg>
                </span>
                <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900">Verifique seu e-mail</h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-500">
                    Enviamos um código de 6 dígitos para
                    <strong class="font-semibold text-slate-700">{{ $maskedEmail }}</strong>.
                    Digite o código abaixo para concluir o acesso.
                </p>
            </div>

            <form wire:submit="verifyCode" class="space-y-5">
                <div>
                    <label for="code" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">
                        Código de verificação
                    </label>
                    <input
                        id="code"
                        wire:model="code"
                        type="text"
                        inputmode="numeric"
                        maxlength="6"
                        autocomplete="one-time-code"
                        placeholder="000000"
                        class="w-full rounded-2xl border bg-slate-50/70 px-4 py-4 text-center font-mono text-3xl font-bold tracking-[0.35em] text-slate-900 outline-none transition placeholder:text-slate-300 focus:bg-white focus:ring-4 {{ $errors->has('code') ? 'border-red-300 focus:border-red-500 focus:ring-red-500/10' : 'border-slate-200 focus:border-blue-500 focus:ring-blue-500/10' }}"
                        autofocus
                    >
                    @error('code')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-slate-400">O código expira em 10 minutos e só pode ser usado uma vez.</p>
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="verifyCode"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-blue-600/20 transition hover:from-blue-700 hover:to-cyan-600 focus:outline-none focus:ring-4 focus:ring-blue-500/20 disabled:cursor-not-allowed disabled:opacity-70"
                >
                    <span wire:loading.remove wire:target="verifyCode">Confirmar código</span>
                    <span wire:loading wire:target="verifyCode" class="flex items-center gap-2">
                        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        Verificando...
                    </span>
                </button>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <button
                        type="button"
                        wire:click="resendCode"
                        wire:loading.attr="disabled"
                        wire:target="resendCode"
                        class="text-xs font-semibold text-blue-600 transition hover:text-blue-700 hover:underline disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="resendCode">Reenviar código</span>
                        <span wire:loading wire:target="resendCode">Reenviando...</span>
                    </button>
                    <button
                        type="button"
                        wire:click="cancelTwoFactor"
                        wire:loading.attr="disabled"
                        class="text-xs font-semibold text-slate-400 transition hover:text-slate-600"
                    >
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
