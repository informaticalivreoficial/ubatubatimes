<div class="space-y-6">
    @section('title', $contract ? 'Editar Contrato' : 'Novo Contrato')

    @php
        $inputClass = 'w-full rounded-xl border bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:bg-white focus:ring-4';
        $normalInput = 'border-slate-200 focus:border-teal-500 focus:ring-teal-500/10';
        $errorInput = 'border-red-300 focus:border-red-500 focus:ring-red-500/10';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
        $errorClass = 'mt-1 block text-xs text-red-600';
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <a href="{{ route('vendas.contracts.index') }}" class="transition hover:text-teal-600">Contratos</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">{{ $contract ? 'Editar' : 'Novo' }}</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-file-signature"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                        {{ $contract ? 'Editar Contrato' : 'Novo Contrato' }}
                    </h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $contract ? 'Atualize as condições do contrato de anúncio.' : 'Cadastre o contrato e gere a primeira fatura automaticamente.' }}
                    </p>
                </div>
            </div>
        </div>

        <a
            href="{{ route('vendas.contracts.index') }}"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900"
        >
            <i class="fas fa-arrow-left text-xs"></i>
            Voltar
        </a>
    </div>

    <form wire:submit.prevent="save" autocomplete="off" class="space-y-5">
        {{-- Dados do contrato --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <i class="fas fa-file-contract text-sm"></i>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Dados do contrato</h2>
                    <p class="text-[11px] text-slate-500">Empresa, plano, valor e vigência do anúncio.</p>
                </div>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="{{ $labelClass }}" for="company_id">*Empresa</label>
                    <select
                        id="company_id"
                        wire:model="company_id"
                        class="{{ $inputClass }} {{ $errors->has('company_id') ? $errorInput : $normalInput }}"
                    >
                        <option value="">-- Selecione uma empresa --</option>
                        @foreach ($companies as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('company_id')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="plan_id">*Plano</label>
                    <select
                        id="plan_id"
                        wire:model="plan_id"
                        class="{{ $inputClass }} {{ $errors->has('plan_id') ? $errorInput : $normalInput }}"
                    >
                        <option value="">-- Selecione um plano --</option>
                        @foreach ($plans as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('plan_id')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="price">*Valor</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-xs font-semibold text-slate-400">
                            R$
                        </span>
                        <input
                            type="text"
                            id="price"
                            inputmode="decimal"
                            wire:model="price"
                            @disabled($free)
                            placeholder="0,00"
                            class="{{ $inputClass }} pl-11 {{ $errors->has('price') ? $errorInput : $normalInput }} disabled:cursor-not-allowed disabled:bg-slate-100 disabled:opacity-60"
                        >
                    </div>
                    @error('price')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="start_date">*Data de início</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400">
                            <i class="fas fa-calendar-day text-xs"></i>
                        </span>
                        <input
                            type="text"
                            id="start_date"
                            wire:model="start_date"
                            placeholder="dd/mm/aaaa"
                            class="{{ $inputClass }} pl-10 {{ $errors->has('start_date') ? $errorInput : $normalInput }}"
                        >
                    </div>
                    @error('start_date')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="end_date">Data de término</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400">
                            <i class="fas fa-calendar-times text-xs"></i>
                        </span>
                        <input
                            type="text"
                            id="end_date"
                            wire:model="end_date"
                            placeholder="dd/mm/aaaa"
                            class="{{ $inputClass }} pl-10 {{ $errors->has('end_date') ? $errorInput : $normalInput }}"
                        >
                    </div>
                    @error('end_date')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                    <p class="mt-1 text-[11px] text-slate-400">Deixe em branco para contrato sem data de término.</p>
                </div>
            </div>
        </section>

        {{-- Condições --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                    <i class="fas fa-sliders-h text-sm"></i>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Condições</h2>
                    <p class="text-[11px] text-slate-500">Cobrança, renovação e status do contrato.</p>
                </div>
            </div>

            <div class="grid gap-3 p-5 sm:grid-cols-3">
                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Contrato Free</p>
                        <p class="text-[11px] text-slate-400">Sem cobrança de fatura</p>
                    </div>
                    <x-forms.toggle wire:model.live="free" :checked="$free" />
                </div>

                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Renovação automática</p>
                        <p class="text-[11px] text-slate-400">Renova ao fim do período</p>
                    </div>
                    <x-forms.toggle wire:model="auto_renew" :checked="$auto_renew" />
                </div>

                <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Ativo</p>
                        <p class="text-[11px] text-slate-400">Disponível para veiculação</p>
                    </div>
                    <x-forms.toggle wire:model="active" :checked="$active" />
                </div>
            </div>

            @if ($free)
                <div class="mx-5 mb-5 flex items-start gap-2.5 rounded-xl border border-violet-100 bg-violet-50/60 px-4 py-3 text-xs text-violet-800">
                    <i class="fas fa-gift mt-0.5 text-violet-500"></i>
                    <p>Contrato free não gera cobrança nem fatura. O valor fica desconsiderado.</p>
                </div>
            @endif
        </section>

        {{-- Ações --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <a
                href="{{ route('vendas.contracts.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900"
            >
                Cancelar
            </a>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="save"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
            >
                <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">
                    <i class="fas fa-check text-xs"></i>
                    {{ $contract ? 'Atualizar contrato' : 'Salvar contrato' }}
                </span>
                <span wire:loading wire:target="save" class="inline-flex items-center gap-2">
                    <i class="fas fa-spinner fa-spin text-xs"></i>
                    Salvando...
                </span>
            </button>
        </div>
    </form>
</div>

@script
<script>
    const priceInput = document.getElementById('price');

    if (priceInput && typeof IMask !== 'undefined') {
        const priceMask = IMask(priceInput, {
            mask: Number,
            scale: 2,
            signed: false,
            thousandsSeparator: '.',
            padFractionalZeros: true,
            normalizeZeros: true,
            radix: ',',
            mapToRadix: ['.'],
            min: 0,
            max: 999999999,
        });

        // Sincroniza o valor mascarado com o Livewire
        priceMask.on('accept', () => {
            priceInput.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    const initDatePicker = (id) => {
        const input = document.getElementById(id);

        if (!input || typeof flatpickr === 'undefined') {
            return;
        }

        if (input._flatpickr) {
            input._flatpickr.destroy();
        }

        flatpickr(input, {
            dateFormat: 'd/m/Y',
            allowInput: true,
            locale: window.FlatpickrPortuguese || 'pt',
            defaultDate: input.value || null,
            onChange: function (selectedDates, dateStr, instance) {
                input.value = selectedDates.length
                    ? instance.formatDate(selectedDates[0], 'd/m/Y')
                    : '';
                input.dispatchEvent(new Event('input', { bubbles: true }));
            },
        });
    };

    initDatePicker('start_date');
    initDatePicker('end_date');
</script>
@endscript
