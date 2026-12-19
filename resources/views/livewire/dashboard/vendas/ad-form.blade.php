<div class="space-y-6">
    @section('title', $ad ? 'Editar Anúncio' : 'Novo Anúncio')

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
                <a href="{{ route('vendas.ads.index') }}" class="transition hover:text-teal-600">Anúncios</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">{{ $ad ? 'Editar' : 'Cadastrar' }}</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-ad"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                        {{ $ad ? 'Editar Anúncio' : 'Novo Anúncio' }}
                    </h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $ad ? 'Atualize os dados do anúncio exibido no portal.' : 'Preencha os dados para cadastrar um novo anúncio.' }}
                    </p>
                </div>
            </div>
        </div>

        <a
            href="{{ route('vendas.ads.index') }}"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900"
        >
            <i class="fas fa-arrow-left text-xs"></i>
            Voltar
        </a>
    </div>

    <form wire:submit.prevent="save" autocomplete="off" class="space-y-5">
        {{-- Identificação --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <i class="fas fa-info-circle text-sm"></i>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Identificação</h2>
                    <p class="text-[11px] text-slate-500">Empresa, plano e contrato vinculados ao anúncio.</p>
                </div>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="{{ $labelClass }}" for="company_id">*Empresa</label>
                    <select
                        id="company_id"
                        wire:model.live="company_id"
                        class="{{ $inputClass }} {{ $errors->has('company_id') ? $errorInput : $normalInput }}"
                    >
                        <option value="">Selecione uma empresa</option>
                        @foreach ($companies as $id => $alias_name)
                            <option value="{{ $id }}">{{ $alias_name }}</option>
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
                        <option value="">Selecione um plano</option>
                        @foreach ($plans as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('plan_id')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="ad_contract_id">Contrato</label>
                    <select
                        id="ad_contract_id"
                        wire:model="ad_contract_id"
                        @disabled(!$company_id)
                        class="{{ $inputClass }} {{ $errors->has('ad_contract_id') ? $errorInput : $normalInput }} disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <option value="">
                            {{ $company_id ? 'Selecione um contrato (opcional)' : 'Selecione uma empresa primeiro' }}
                        </option>
                        @foreach ($contracts as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('ad_contract_id')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="{{ $labelClass }}" for="title">Título</label>
                    <input
                        id="title"
                        type="text"
                        wire:model="title"
                        placeholder="Título interno do anúncio"
                        class="{{ $inputClass }} {{ $errors->has('title') ? $errorInput : $normalInput }}"
                    >
                    @error('title')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="link">Link</label>
                    <input
                        id="link"
                        type="url"
                        wire:model="link"
                        placeholder="https://exemplo.com.br"
                        class="{{ $inputClass }} {{ $errors->has('link') ? $errorInput : $normalInput }}"
                    >
                    @error('link')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Exibição --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                    <i class="fas fa-calendar-day text-sm"></i>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Período e status</h2>
                    <p class="text-[11px] text-slate-500">O anúncio só é exibido dentro do período e quando ativo.</p>
                </div>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="{{ $labelClass }}" for="start_date">*Início</label>
                    <input
                        id="start_date"
                        type="date"
                        wire:model="start_date"
                        class="{{ $inputClass }} {{ $errors->has('start_date') ? $errorInput : $normalInput }}"
                    >
                    @error('start_date')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}" for="end_date">*Fim</label>
                    <input
                        id="end_date"
                        type="date"
                        wire:model="end_date"
                        class="{{ $inputClass }} {{ $errors->has('end_date') ? $errorInput : $normalInput }}"
                    >
                    @error('end_date')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex items-end">
                    <div class="flex h-[46px] w-full items-center rounded-xl border border-slate-200 bg-slate-50/70 px-3.5">
                        <x-forms.toggle wire:model="active" :checked="$active">
                            Anúncio ativo
                        </x-forms.toggle>
                    </div>
                </div>
            </div>
        </section>

        {{-- Imagem --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <i class="fas fa-image text-sm"></i>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-800">Imagem do anúncio</h2>
                    <p class="text-[11px] text-slate-500">Formatos aceitos: JPG, PNG ou WEBP, até 2 MB.</p>
                </div>
            </div>

            <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-start">
                <div class="relative w-full max-w-[320px]">
                    <div class="group relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <img
                            src="{{ $this->imageUrl }}"
                            alt="Prévia do anúncio"
                            class="h-[180px] w-full object-contain p-3 transition duration-200 group-hover:scale-105"
                        >

                        <label
                            for="ad-image"
                            class="absolute inset-0 flex cursor-pointer items-center justify-center bg-slate-900/45 opacity-0 transition group-hover:opacity-100"
                        >
                            <span class="inline-flex items-center gap-2 rounded-lg bg-white/95 px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm">
                                <i class="fas fa-upload text-xs"></i>
                                Alterar imagem
                            </span>
                        </label>

                        <div
                            wire:loading
                            wire:target="image"
                            class="absolute inset-0 flex items-center justify-center bg-white/75 text-xs font-semibold text-slate-600"
                        >
                            <i class="fas fa-spinner fa-spin mr-2"></i>
                            Enviando...
                        </div>
                    </div>

                    <input
                        type="file"
                        id="ad-image"
                        wire:model="image"
                        accept="image/png,image/jpeg,image/webp"
                        class="hidden"
                    >

                    @error('image')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div class="min-w-0 flex-1">
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-4 text-xs leading-relaxed text-slate-500">
                        <p class="flex items-center gap-2 font-semibold text-slate-600">
                            <i class="fas fa-lightbulb text-amber-400"></i>
                            Dica
                        </p>
                        <p class="mt-1.5">
                            Use imagens com as dimensões do plano selecionado para evitar cortes. A imagem é otimizada automaticamente ao salvar.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Ações --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
            <a
                href="{{ route('vendas.ads.index') }}"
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
                    {{ $ad ? 'Atualizar anúncio' : 'Cadastrar anúncio' }}
                </span>
                <span wire:loading wire:target="save" class="inline-flex items-center gap-2">
                    <i class="fas fa-spinner fa-spin text-xs"></i>
                    Salvando...
                </span>
            </button>
        </div>
    </form>
</div>
