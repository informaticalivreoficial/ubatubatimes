<div class="mx-auto max-w-md">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @if ($sent)
            <div class="text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-600">
                    <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                </span>
                <h2 class="mt-4 text-xl font-extrabold text-slate-900">Verifique seu e-mail</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    Se o e-mail informado estiver cadastrado como e-mail da empresa ou do responsável,
                    enviaremos um link seguro para você entrar na área do anunciante.
                </p>
                <p class="mt-2 text-xs text-slate-400">
                    O link é válido por 15 minutos. Confira também a pasta de spam.
                </p>
                <button type="button" wire:click="resetForm"
                        class="mt-5 inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Usar outro e-mail
                </button>
            </div>
        @else
            <div class="text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-2xl text-red-600">
                    <i class="fa-solid fa-store" aria-hidden="true"></i>
                </span>
                <h2 class="mt-4 text-xl font-extrabold text-slate-900">Área do anunciante</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    Informe o e-mail cadastrado da empresa ou do responsável. Enviaremos um link seguro
                    para você acompanhar seu plano, faturas e dados do perfil no Guia de Ubatuba.
                </p>
            </div>

            <form wire:submit="submit" class="mt-6 space-y-4">
                <div>
                    <label for="portal-email" class="mb-1 block text-xs font-bold text-slate-600">E-mail cadastrado *</label>
                    <input id="portal-email" type="email" wire:model="email" autocomplete="email" autofocus
                           placeholder="contato@suaempresa.com.br"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700 disabled:opacity-60">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span wire:loading.remove wire:target="submit">Receber link de acesso</span>
                    <span wire:loading wire:target="submit">Enviando...</span>
                </button>
            </form>

            <p class="mt-5 text-center text-xs text-slate-400">
                Ainda não tem cadastro?
                <a href="{{ route('web.guiaCadastrarEmpresa') }}" class="font-bold text-red-600 hover:underline">Cadastre sua empresa grátis</a>
            </p>
        @endif
    </div>
</div>
