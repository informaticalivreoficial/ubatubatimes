<div class="mx-auto max-w-4xl">
    <div class="grid grid-cols-1 gap-6 md:grid-cols-5">
        {{-- Resumo do plano --}}
        <div class="md:col-span-2">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wide text-red-600">Plano escolhido</p>
                <h2 class="mt-1 text-2xl font-extrabold text-slate-900">{{ $plan->name }}</h2>
                <p class="mt-3 text-3xl font-extrabold text-slate-900">{{ $plan->price_label }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $plan->period_label }} • pagamento via PIX</p>

                @if ($plan->description)
                    <p class="mt-4 text-sm leading-relaxed text-slate-600">{{ $plan->description }}</p>
                @endif

                <ul class="mt-5 space-y-2 border-t border-slate-100 pt-5 text-sm text-slate-700">
                    @foreach ($plan->features_list as $feature)
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-circle-check mt-0.5 text-emerald-500" aria-hidden="true"></i>
                            <span>{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-5 rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-500">
                    <i class="fa-solid fa-shield-halved mr-1 text-slate-400" aria-hidden="true"></i>
                    O QR Code PIX tem prazo de validade indicado na tela de pagamento. A ativação é automática assim que o PagBank confirmar o pagamento.
                </p>
            </div>
        </div>

        {{-- Formulário --}}
        <div class="md:col-span-3">
            <form wire:submit="submit" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-extrabold text-slate-900">Dados para o pagamento</h2>
                <p class="mt-1 text-xs text-slate-500">
                    O PagBank exige o CPF/CNPJ do responsável para emitir a cobrança PIX.
                </p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="company_email" class="mb-1 block text-xs font-bold text-slate-600">E-mail cadastrado da empresa *</label>
                        <input id="company_email" type="email" wire:model.blur="company_email"
                               placeholder="contato@suaempresa.com.br"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                        @error('company_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @if ($companyFound)
                            <p class="mt-1 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                Empresa encontrada: {{ $companyName }}
                            </p>
                        @endif
                    </div>

                    <div>
                        <label for="customer_name" class="mb-1 block text-xs font-bold text-slate-600">Nome completo do responsável *</label>
                        <input id="customer_name" type="text" wire:model="customer_name"
                               placeholder="Nome e sobrenome"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                        @error('customer_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="tax_id" class="mb-1 block text-xs font-bold text-slate-600">CPF ou CNPJ *</label>
                            <input id="tax_id" type="text" wire:model="tax_id" inputmode="numeric"
                                   placeholder="Somente números"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('tax_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="phone" class="mb-1 block text-xs font-bold text-slate-600">Celular/WhatsApp *</label>
                            <input id="phone" type="tel" wire:model="phone"
                                   placeholder="(12) 99999-0000"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                            @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @error('pagamento')
                        <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            <i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                        class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700 disabled:opacity-60">
                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                    <span wire:loading.remove wire:target="submit">Gerar PIX de {{ $plan->price_label }}</span>
                    <span wire:loading wire:target="submit">Gerando cobrança...</span>
                </button>

                <p class="mt-3 text-center text-[11px] leading-relaxed text-slate-400">
                    Ao continuar você concorda com os termos de uso do Guia de Ubatuba. O pagamento é processado pelo PagBank.
                </p>
            </form>
        </div>
    </div>
</div>
