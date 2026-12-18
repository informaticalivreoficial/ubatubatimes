<div class="space-y-6">
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:bg-white focus:ring-4';
        $normalInput = 'border-slate-200 focus:border-teal-500 focus:ring-teal-500/10';
        $errorInput = 'border-red-300 focus:border-red-500 focus:ring-red-500/10';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
        $errorClass = 'mt-1 block text-xs text-red-600';
        $sectionTitle = 'flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400';
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <a href="{{ route('companies.index') }}" class="transition hover:text-teal-600">Empresas</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">{{ $company->exists ? 'Editar' : 'Cadastrar' }}</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-building"></i>
                </span>
                <div class="min-w-0">
                    <h1 class="truncate text-2xl font-bold tracking-tight text-slate-800">
                        {{ $company->exists ? 'Editar Empresa' : 'Cadastrar Empresa' }}
                    </h1>
                    <p class="mt-0.5 truncate text-xs text-slate-500">
                        @if ($company->exists)
                            {{ $alias_name ?: 'Empresa #' . $company->id }}
                        @else
                            Preencha os dados abaixo para cadastrar uma nova empresa no Guia
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @if ($company->exists && $company->slug)
                <a
                    href="{{ route('web.guiaEmpresa', ['slug' => $company->slug]) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-sky-200 hover:bg-sky-50 hover:text-sky-700"
                >
                    <i class="fas fa-external-link-alt text-xs"></i>
                    Ver no site
                </a>
            @endif

            <a
                href="{{ route('companies.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900"
            >
                <i class="fas fa-arrow-left text-xs"></i>
                Voltar
            </a>
        </div>
    </div>

    <div
        x-data="{
            tab: @entangle('currentTab'),
            init() {
                if (!this.tab) this.tab = 'dados';
            }
        }"
        class="space-y-5"
    >
        {{-- Abas --}}
        <div class="inline-flex flex-wrap items-center gap-1 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm">
            <button
                type="button"
                @click="tab = 'dados'"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition focus:outline-none"
                :class="tab === 'dados' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'"
            >
                <i class="fas fa-file-alt text-xs"></i>
                Dados
            </button>
            <button
                type="button"
                @click="tab = 'imagens'"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition focus:outline-none"
                :class="tab === 'imagens' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'"
            >
                <i class="fas fa-images text-xs"></i>
                Imagens
                @php
                    $savedCount = $company->exists ? $company->images()->count() : 0;
                    $totalImages = $savedCount + count($images);
                @endphp
                @if ($totalImages > 0)
                    <span
                        class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                        :class="tab === 'imagens' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
                    >{{ $totalImages }}</span>
                @endif
            </button>
            <button
                type="button"
                @click="tab = 'seo'"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition focus:outline-none"
                :class="tab === 'seo' ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'"
            >
                <i class="fas fa-search text-xs"></i>
                SEO & Mídia
            </button>
        </div>

        {{-- Aba Dados --}}
        <div x-show="tab === 'dados'" x-transition.opacity.duration.150ms class="space-y-5">
            {{-- Identificação --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                        <i class="fas fa-id-card text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Identificação</h2>
                        <p class="text-[11px] text-slate-500">Dados da empresa, responsável e categoria no Guia.</p>
                    </div>
                </div>

                <div class="space-y-5 p-5">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="sm:col-span-2">
                            <label class="{{ $labelClass }}">Cliente?</label>
                            <div class="inline-flex overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70">
                                <label for="clientsim" class="cursor-pointer">
                                    <input id="clientsim" type="radio" value="1" wire:model="client" class="peer sr-only">
                                    <span class="block px-5 py-2.5 text-xs font-semibold text-slate-500 transition peer-checked:bg-teal-600 peer-checked:text-white">Sim</span>
                                </label>
                                <label for="clientnao" class="cursor-pointer border-l border-slate-200">
                                    <input id="clientnao" type="radio" value="0" wire:model="client" class="peer sr-only">
                                    <span class="block px-5 py-2.5 text-xs font-semibold text-slate-500 transition peer-checked:bg-teal-600 peer-checked:text-white">Não</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label class="{{ $labelClass }}" for="responsable_name">*Responsável</label>
                            <input
                                id="responsable_name"
                                wire:model="responsable_name"
                                placeholder="Nome do responsável"
                                class="{{ $inputClass }} {{ $errors->has('responsable_name') ? $errorInput : $normalInput }}"
                            >
                            @error('responsable_name')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="responsable_email">*Email do responsável</label>
                            <input
                                id="responsable_email"
                                type="email"
                                wire:model="responsable_email"
                                placeholder="email@responsavel.com"
                                class="{{ $inputClass }} {{ $errors->has('responsable_email') ? $errorInput : $normalInput }}"
                            >
                            @error('responsable_email')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="responsable_cpf">CPF</label>
                            <input
                                id="responsable_cpf"
                                type="text"
                                placeholder="000.000.000-00"
                                wire:model="responsable_cpf"
                                x-mask="999.999.999-99"
                                class="{{ $inputClass }} {{ $normalInput }}"
                            >
                        </div>
                    </div>

                    <hr class="border-slate-100">

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="{{ $labelClass }}" for="alias_name">*Nome fantasia</label>
                            <input
                                id="alias_name"
                                wire:model="alias_name"
                                placeholder="Nome da empresa"
                                class="{{ $inputClass }} {{ $errors->has('alias_name') ? $errorInput : $normalInput }}"
                            >
                            @error('alias_name')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="social_name">Razão social</label>
                            <input
                                id="social_name"
                                wire:model="social_name"
                                placeholder="Razão social"
                                class="{{ $inputClass }} {{ $normalInput }}"
                            >
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="document_company">CNPJ</label>
                            <input
                                id="document_company"
                                x-mask="99.999.999/9999-99"
                                wire:model="document_company"
                                placeholder="00.000.000/0000-00"
                                class="{{ $inputClass }} {{ $normalInput }}"
                            >
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="document_company_secondary">Inscrição estadual</label>
                            <input
                                id="document_company_secondary"
                                wire:model="document_company_secondary"
                                placeholder="Inscrição estadual"
                                class="{{ $inputClass }} {{ $normalInput }}"
                            >
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="first_year">Ano de início</label>
                            <input
                                id="first_year"
                                wire:model="first_year"
                                placeholder="Ex.: 2015"
                                class="{{ $inputClass }} {{ $normalInput }}"
                            >
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="category_id">Categoria</label>
                            <select id="category_id" wire:model.live="category_id" class="{{ $inputClass }} {{ $normalInput }}">
                                <option value="">Selecione a categoria</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="sub_category_id">Subcategoria</label>
                            <select
                                id="sub_category_id"
                                wire:model="sub_category_id"
                                @disabled(!$category_id)
                                class="{{ $inputClass }} {{ $normalInput }} disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="">Selecione a subcategoria</option>
                                @foreach ($subcategories as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="guia">Exibir no Guia?</label>
                            <select id="guia" wire:model="guia" class="{{ $inputClass }} {{ $normalInput }}">
                                <option value="1">Sim</option>
                                <option value="0">Não</option>
                            </select>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Plano e destaque --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                        <i class="fas fa-layer-group text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Plano e destaque no Guia</h2>
                        <p class="text-[11px] text-slate-500">Define selo, prioridade, relatório de contatos e validade do plano.</p>
                    </div>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="{{ $labelClass }}" for="company_plan_id">Plano</label>
                        <select id="company_plan_id" wire:model="company_plan_id" class="{{ $inputClass }} {{ $normalInput }}">
                            <option value="">— Selecione —</option>
                            @foreach ($companyPlans as $plan)
                                <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->price_label }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="plan_expires_at">Validade do plano</label>
                        <input
                            id="plan_expires_at"
                            type="date"
                            wire:model="plan_expires_at"
                            class="{{ $inputClass }} {{ $errors->has('plan_expires_at') ? $errorInput : $normalInput }}"
                        >
                        @error('plan_expires_at')
                            <span class="{{ $errorClass }}">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="verified">Verificado?</label>
                        <select id="verified" wire:model="verified" class="{{ $inputClass }} {{ $normalInput }}">
                            <option value="1">Sim</option>
                            <option value="0">Não</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="opening_hours">Horário de funcionamento</label>
                        <input
                            id="opening_hours"
                            wire:model="opening_hours"
                            placeholder="Ex.: Ter a Dom, 11h às 23h"
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>

                    <div class="sm:col-span-2 lg:col-span-2">
                        <label class="{{ $labelClass }}" for="video_url">Vídeo (URL YouTube/Vimeo)</label>
                        <input
                            id="video_url"
                            wire:model="video_url"
                            placeholder="https://youtu.be/..."
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>
                </div>
            </section>

            {{-- Contato --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                        <i class="fas fa-address-book text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Contato</h2>
                        <p class="text-[11px] text-slate-500">Telefones, e-mails e canais de atendimento exibidos na página da empresa.</p>
                    </div>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="{{ $labelClass }}" for="phone">Telefone fixo</label>
                        <input
                            id="phone"
                            type="text"
                            placeholder="(00) 0000-0000"
                            x-mask="(99) 9999-9999"
                            wire:model="phone"
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="cell_phone">*Celular / WhatsApp principal</label>
                        <input
                            id="cell_phone"
                            type="text"
                            placeholder="(00) 00000-0000"
                            x-mask="(99) 99999-9999"
                            wire:model="cell_phone"
                            class="{{ $inputClass }} {{ $errors->has('cell_phone') ? $errorInput : $normalInput }}"
                        >
                        @error('cell_phone')
                            <span class="{{ $errorClass }}">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="whatsapp">WhatsApp</label>
                        <input
                            id="whatsapp"
                            type="text"
                            placeholder="(00) 00000-0000"
                            x-mask="(99) 99999-9999"
                            wire:model="whatsapp"
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="email">*Email</label>
                        <input
                            id="email"
                            type="email"
                            placeholder="contato@empresa.com"
                            wire:model="email"
                            class="{{ $inputClass }} {{ $errors->has('email') ? $errorInput : $normalInput }}"
                        >
                        @error('email')
                            <span class="{{ $errorClass }}">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="additional_email">Email adicional</label>
                        <input
                            id="additional_email"
                            type="email"
                            placeholder="Email alternativo"
                            wire:model="additional_email"
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="telegram">Telegram</label>
                        <input
                            id="telegram"
                            placeholder="Telegram"
                            wire:model="telegram"
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>
                </div>
            </section>

            {{-- Endereço --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i class="fas fa-map-marker-alt text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Endereço</h2>
                        <p class="text-[11px] text-slate-500">Informe o CEP para preencher automaticamente estado, cidade, rua e bairro.</p>
                    </div>
                </div>

                <div class="space-y-4 p-5">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div x-ref="zipcode">
                            <label class="{{ $labelClass }}" for="zipcode">*CEP</label>
                            <input
                                id="zipcode"
                                type="text"
                                x-mask="99.999-999"
                                wire:model.lazy="zipcode"
                                placeholder="00000-000"
                                class="{{ $inputClass }} {{ $errors->has('zipcode') ? $errorInput : $normalInput }}"
                            >
                            @error('zipcode')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="state">*Estado</label>
                            <input
                                id="state"
                                wire:model="state"
                                readonly
                                class="{{ $inputClass }} {{ $normalInput }} cursor-not-allowed opacity-70"
                            >
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="city">*Cidade</label>
                            <input
                                id="city"
                                wire:model="city"
                                readonly
                                class="{{ $inputClass }} {{ $normalInput }} cursor-not-allowed opacity-70"
                            >
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="street">*Rua</label>
                            <input
                                id="street"
                                wire:model="street"
                                readonly
                                class="{{ $inputClass }} {{ $normalInput }} cursor-not-allowed opacity-70"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label class="{{ $labelClass }}" for="neighborhood">*Bairro</label>
                            <input
                                id="neighborhood"
                                wire:model="neighborhood"
                                readonly
                                class="{{ $inputClass }} {{ $normalInput }} cursor-not-allowed opacity-70"
                            >
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="number">*Número</label>
                            <input
                                id="number"
                                placeholder="Número do endereço"
                                wire:model="number"
                                class="{{ $inputClass }} {{ $normalInput }}"
                            >
                        </div>

                        <div>
                            <label class="{{ $labelClass }}" for="complement">Complemento</label>
                            <input
                                id="complement"
                                wire:model="complement"
                                placeholder="Sala, bloco, referência..."
                                class="{{ $inputClass }} {{ $normalInput }}"
                            >
                        </div>
                    </div>
                </div>
            </section>

            {{-- Informações adicionais --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                        <i class="fas fa-info-circle text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Informações adicionais</h2>
                        <p class="text-[11px] text-slate-500">Dados complementares exibidos na página da empresa.</p>
                    </div>
                </div>

                <div class="p-5">
                    <label class="{{ $labelClass }}" for="information">Informações adicionais</label>
                    <textarea
                        id="information"
                        rows="5"
                        wire:model="information"
                        placeholder="Formas de pagamento, diferenciais, observações..."
                        class="{{ $inputClass }} {{ $normalInput }} resize-y leading-relaxed"
                    >{{ $information ?? '' }}</textarea>
                </div>
            </section>
        </div>

        {{-- Aba Imagens --}}
        <div x-show="tab === 'imagens'" x-transition.opacity.duration.150ms class="relative">
            <div
                wire:loading
                wire:target="images"
                class="absolute inset-0 z-[10000] flex items-center justify-center rounded-2xl bg-white/80 backdrop-blur-sm"
            >
                <div class="flex flex-col items-center gap-2">
                    <i class="fas fa-circle-notch fa-spin text-2xl text-teal-600"></i>
                    <span class="text-sm font-medium text-slate-700">Carregando imagens...</span>
                </div>
            </div>

            <div class="space-y-5">
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                            <i class="fas fa-cloud-upload-alt text-sm"></i>
                        </span>
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">Galeria de imagens</h2>
                            <p class="text-[11px] text-slate-500">Envie fotos da empresa, defina a capa e aplique marca d’água.</p>
                        </div>
                    </div>

                    <div class="space-y-5 p-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="{{ $labelClass }}" for="caption_img_cover">Legenda da imagem de capa</label>
                                <input
                                    id="caption_img_cover"
                                    type="text"
                                    wire:model="caption_img_cover"
                                    placeholder="Ex.: Fachada da empresa"
                                    class="{{ $inputClass }} {{ $normalInput }}"
                                >
                            </div>

                            <div>
                                <label class="{{ $labelClass }}" for="images">Upload de imagens</label>
                                <input
                                    id="images"
                                    type="file"
                                    wire:model="images"
                                    multiple
                                    accept="image/png,image/jpeg,image/webp"
                                    class="block w-full cursor-pointer rounded-xl border border-slate-200 bg-slate-50/70 text-sm text-slate-500 outline-none transition file:mr-4 file:border-0 file:bg-teal-50 file:px-4 file:py-2.5 file:text-xs file:font-semibold file:text-teal-700 hover:file:bg-teal-100"
                                >
                                @error('images')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        @if(count($images) > 1)
                            <div class="flex items-start gap-2 rounded-xl border border-sky-100 bg-sky-50 px-4 py-3 text-xs text-sky-800">
                                <i class="fas fa-info-circle mt-0.5 text-sky-500"></i>
                                <p>
                                    <strong>Dica:</strong> arraste e solte as imagens para reordená-las.
                                    A nova ordem é salva automaticamente.
                                </p>
                            </div>
                        @endif
                    </div>
                </section>

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                                <i class="fas fa-images text-sm"></i>
                            </span>
                            <h2 class="text-sm font-semibold text-slate-800">Imagens enviadas</h2>
                        </div>
                        <span class="rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-200">
                            {{ $totalImages }} {{ $totalImages === 1 ? 'imagem' : 'imagens' }}
                        </span>
                    </div>

                    <div class="p-5" x-data="imageGallery()">
                        @if ($totalImages === 0)
                            <div class="rounded-2xl border border-dashed border-slate-300 p-8 text-center">
                                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-lg text-slate-400">
                                    <i class="fas fa-image"></i>
                                </span>
                                <p class="mt-3 text-sm font-semibold text-slate-700">Nenhuma imagem enviada</p>
                                <p class="mt-1 text-xs text-slate-500">Use o campo de upload acima para adicionar fotos à galeria.</p>
                            </div>
                        @else
                            <div class="flex flex-wrap gap-4" id="sortable-gallery">
                                {{-- Imagens já salvas (vindas do banco) --}}
                                @foreach ($company->images ?? [] as $savedImage)
                                    <div
                                        class="image-item relative cursor-move"
                                        data-id="{{ $savedImage->id }}"
                                        draggable="true"
                                        @dragstart="dragStart($event)"
                                        @dragover.prevent="dragOver($event)"
                                        @drop="drop($event)"
                                        @dragend="dragEnd($event)"
                                    >
                                        <img
                                            src="{{ Storage::url($savedImage->path) }}"
                                            alt="Imagem da empresa"
                                            class="h-36 w-36 cursor-pointer rounded-xl border object-cover transition-transform hover:scale-105 {{ $savedImage->cover ? 'border-teal-500 ring-4 ring-teal-500/30' : 'border-slate-200' }}"
                                            @click="showModal = true; imageUrl = @js(Storage::url($savedImage->path))"
                                        >

                                        {{-- Indicador de drag --}}
                                        <div class="absolute left-1.5 top-1.5 rounded-lg bg-slate-900/60 px-1.5 py-1 text-white">
                                            <i class="fas fa-grip-lines text-[10px]"></i>
                                        </div>

                                        {{-- Número da ordem --}}
                                        <div class="absolute left-10 top-1.5 rounded-lg bg-slate-900/70 px-2 py-1 text-[10px] font-bold text-white">
                                            {{ $loop->index + 1 }}
                                        </div>

                                        {{-- Botão de excluir --}}
                                        <button
                                            type="button"
                                            wire:click="removeSavedImage({{ $savedImage->id }})"
                                            title="Excluir imagem"
                                            class="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-red-500 text-xs text-white transition hover:bg-red-600"
                                        >
                                            <i class="fas fa-times text-[10px]"></i>
                                        </button>

                                        {{-- Botão de definir/remover capa --}}
                                        <button
                                            type="button"
                                            wire:click="toggleCover({{ $savedImage->id }})"
                                            class="absolute bottom-1.5 left-1.5 right-1.5 rounded-lg px-2 py-1.5 text-[10px] font-semibold transition {{ $savedImage->cover ? 'bg-teal-600 text-white hover:bg-teal-700' : 'bg-slate-900/60 text-white hover:bg-slate-900/80' }}"
                                        >
                                            {{ $savedImage->cover ? 'Remover capa' : 'Definir capa' }}
                                        </button>

                                        @if (!$savedImage->watermark)
                                            <button
                                                type="button"
                                                title="Inserir marca d’água"
                                                wire:click="applyWatermarkImage({{ $savedImage->id }})"
                                                class="absolute bottom-1.5 right-1.5 flex h-7 w-7 items-center justify-center rounded-lg bg-amber-400 text-xs text-white transition hover:bg-amber-500"
                                            >
                                                <i class="fas fa-copyright text-[10px]"></i>
                                            </button>
                                        @else
                                            <span class="absolute bottom-1.5 right-1.5 flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-500 text-xs text-white" title="Com marca d’água">
                                                <i class="fas fa-check text-[10px]"></i>
                                            </span>
                                        @endif
                                    </div>
                                @endforeach

                                {{-- Imagens recém-uploadadas via Livewire --}}
                                @foreach ($images as $index => $image)
                                    <div class="relative">
                                        <img
                                            src="{{ $image->temporaryUrl() }}"
                                            alt="Nova imagem"
                                            class="h-36 w-36 cursor-pointer rounded-xl border border-amber-300 object-cover opacity-80"
                                            @click="showModal = true; imageUrl = @js($image->temporaryUrl())"
                                        >

                                        <div class="absolute left-1.5 top-1.5 rounded-lg bg-amber-400 px-2 py-1 text-[10px] font-bold text-white">
                                            NOVA
                                        </div>

                                        <button
                                            type="button"
                                            wire:click="removeTempImage({{ $index }})"
                                            title="Remover imagem"
                                            class="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-red-500 text-xs text-white transition hover:bg-red-600"
                                        >
                                            <i class="fas fa-times text-[10px]"></i>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Modal de imagem --}}
                        <div
                            x-show="showModal"
                            x-cloak
                            x-transition.opacity
                            class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/75 p-4 backdrop-blur-sm"
                            @click.self="showModal = false"
                            @keydown.escape.window="showModal = false"
                            style="display: none;"
                        >
                            <div class="relative">
                                <img
                                    :src="imageUrl"
                                    alt="Visualização"
                                    class="mx-auto max-h-[75vh] max-w-[80vw] rounded-2xl bg-white object-contain p-3 shadow-2xl"
                                >
                                <button
                                    type="button"
                                    @click="showModal = false"
                                    class="absolute -right-2 -top-2 flex h-9 w-9 items-center justify-center rounded-full bg-white text-slate-600 shadow-lg transition hover:bg-slate-100 hover:text-slate-900"
                                    aria-label="Fechar"
                                >
                                    <i class="fas fa-times text-sm"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- Aba SEO --}}
        <div x-show="tab === 'seo'" x-transition.opacity.duration.150ms class="space-y-5">
            {{-- Logomarca e MetaImg --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                        <i class="fas fa-image text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Logomarca e imagem de compartilhamento</h2>
                        <p class="text-[11px] text-slate-500">Imagens usadas no Guia, em listagens e ao compartilhar links da empresa.</p>
                    </div>
                </div>

                <div class="grid gap-6 p-5 md:grid-cols-2">
                    {{-- LOGO --}}
                    <div>
                        <label class="{{ $labelClass }}">
                            Logomarca
                            <span class="font-normal normal-case tracking-normal text-slate-400">
                                ({{ config('app.logomarca_width') }}x{{ config('app.logomarca_height') }})
                            </span>
                        </label>

                        <input
                            type="file"
                            id="logo"
                            wire:model="logo"
                            accept="image/png,image/jpeg,image/webp"
                            class="hidden"
                        >

                        <label for="logo" class="block w-full max-w-[280px] cursor-pointer">
                            <div class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                                <img
                                    src="{{ $this->logoUrl }}"
                                    alt="{{ $alias_name }}"
                                    class="h-[180px] w-full object-contain p-3 transition group-hover:scale-105"
                                >

                                <div class="absolute inset-0 flex items-center justify-center bg-slate-900/40 opacity-0 transition group-hover:opacity-100">
                                    <span class="rounded-lg bg-white/90 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                        Alterar imagem
                                    </span>
                                </div>

                                <div wire:loading wire:target="logo" class="absolute inset-0 flex items-center justify-center bg-white/70">
                                    <span class="flex items-center gap-2 text-xs font-medium text-slate-600">
                                        <i class="fas fa-circle-notch fa-spin text-teal-600"></i>
                                        Enviando...
                                    </span>
                                </div>
                            </div>
                        </label>

                        @error('logo')
                            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- META IMG --}}
                    <div>
                        <label class="{{ $labelClass }}">
                            MetaImg
                            <span class="font-normal normal-case tracking-normal text-slate-400">
                                ({{ config('app.metaimg_width') }}x{{ config('app.metaimg_height') }})
                            </span>
                        </label>

                        <input
                            type="file"
                            id="metaimg"
                            wire:model="metaimg"
                            accept="image/png,image/jpeg,image/webp"
                            class="hidden"
                        >

                        <label for="metaimg" class="block w-full max-w-[280px] cursor-pointer">
                            <div class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                                <img
                                    src="{{ $this->metaimgUrl }}"
                                    alt="{{ $alias_name }}"
                                    class="h-[180px] w-full object-contain p-3 transition group-hover:scale-105"
                                >

                                <div class="absolute inset-0 flex items-center justify-center bg-slate-900/40 opacity-0 transition group-hover:opacity-100">
                                    <span class="rounded-lg bg-white/90 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                        Alterar imagem
                                    </span>
                                </div>

                                <div wire:loading wire:target="metaimg" class="absolute inset-0 flex items-center justify-center bg-white/70">
                                    <span class="flex items-center gap-2 text-xs font-medium text-slate-600">
                                        <i class="fas fa-circle-notch fa-spin text-teal-600"></i>
                                        Enviando...
                                    </span>
                                </div>
                            </div>
                        </label>

                        @error('metaimg')
                            <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            {{-- MetaTags --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                        <i class="fas fa-tags text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">MetaTags</h2>
                        <p class="text-[11px] text-slate-500">Palavras-chave usadas para SEO e busca interna. Pressione Enter para adicionar.</p>
                    </div>
                </div>

                <div class="p-5">
                    <div
                        x-data="{
                            tags: @entangle('metatags'),
                            input: '',
                            addTag() {
                                const trimmed = this.input.trim();
                                if (trimmed && !this.tags.includes(trimmed)) {
                                    this.tags.push(trimmed);
                                }
                                this.input = '';
                            },
                            removeTag(index) {
                                this.tags.splice(index, 1);
                            }
                        }"
                        class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 transition focus-within:border-teal-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-teal-500/10"
                    >
                        <div class="mb-3 flex flex-wrap gap-2">
                            <template x-for="(tag, index) in tags" :key="index">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-600 px-3 py-1 text-xs font-semibold text-white">
                                    <span x-text="tag"></span>
                                    <button type="button" @click="removeTag(index)" class="text-teal-100 transition hover:text-white">&times;</button>
                                </span>
                            </template>
                            <template x-if="tags.length === 0">
                                <span class="text-xs text-slate-400">Nenhuma tag adicionada ainda.</span>
                            </template>
                        </div>

                        <input
                            type="text"
                            x-model="input"
                            @keydown.enter.prevent="addTag"
                            placeholder="Digite uma tag e pressione Enter"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10"
                        >
                    </div>
                </div>
            </section>

            {{-- Links e redes sociais --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <i class="fas fa-link text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Site e redes sociais</h2>
                        <p class="text-[11px] text-slate-500">Links exibidos na página da empresa no Guia.</p>
                    </div>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="{{ $labelClass }}" for="url">URL</label>
                        <input
                            id="url"
                            type="text"
                            placeholder="https://www.empresa.com.br"
                            wire:model="url"
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="facebook">Facebook</label>
                        <input
                            id="facebook"
                            placeholder="https://facebook.com/..."
                            wire:model="facebook"
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="instagram">Instagram</label>
                        <input
                            id="instagram"
                            placeholder="https://instagram.com/..."
                            wire:model="instagram"
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="linkedin">LinkedIn</label>
                        <input
                            id="linkedin"
                            placeholder="https://linkedin.com/..."
                            wire:model="linkedin"
                            class="{{ $inputClass }} {{ $normalInput }}"
                        >
                    </div>
                </div>
            </section>

            {{-- Conteúdo e mapa --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                        <i class="fas fa-pen-nib text-sm"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Conteúdo e mapa</h2>
                        <p class="text-[11px] text-slate-500">Descrição completa da empresa e código de incorporação do Google Maps.</p>
                    </div>
                </div>

                <div class="space-y-5 p-5">
                    <div>
                        <label class="{{ $labelClass }}">Conteúdo</label>
                        <div class="overflow-hidden rounded-2xl border border-slate-200">
                            <x-editor-quill
                                :value="$this->content"
                                model="content"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}" for="maps">
                            Mapa do Google
                            <span class="font-normal normal-case tracking-normal text-sky-600">
                                (copie o código de incorporação do Google Maps e cole abaixo)
                            </span>
                        </label>
                        <textarea
                            id="maps"
                            rows="5"
                            wire:model="maps"
                            placeholder="<iframe src=&quot;https://www.google.com/maps/embed?...&quot;></iframe>"
                            class="{{ $inputClass }} {{ $normalInput }} resize-y font-mono text-xs leading-relaxed"
                        ></textarea>
                    </div>
                </div>
            </section>
        </div>

        {{-- Barra de ações --}}
        <div class="sticky bottom-4 z-10 flex flex-col-reverse gap-3 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-lg backdrop-blur sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">
                <span class="font-semibold text-slate-600">Rascunho</span> mantém a empresa inativa.
                <span class="font-semibold text-slate-600">Publicar</span> deixa a empresa ativa no Guia.
            </p>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <button
                    wire:loading.attr="disabled"
                    wire:target="images"
                    type="button"
                    wire:click="save('draft')"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
                >
                    <i class="fas fa-save text-xs"></i>
                    {{ $company->exists ? 'Atualizar Rascunho' : 'Salvar Rascunho' }}
                </button>

                <button
                    wire:loading.attr="disabled"
                    wire:target="images"
                    type="button"
                    wire:click="save('published')"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
                >
                    <i class="fas fa-check text-xs"></i>
                    {{ $company->exists ? 'Atualizar e Publicar' : 'Salvar e Publicar' }}
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        function imageGallery() {
            return {
                showModal: false,
                imageUrl: null,
                draggedElement: null,

                dragStart(e) {
                    this.draggedElement = e.target.closest('.image-item');
                    this.draggedElement.classList.add('opacity-50', 'scale-95');
                    e.dataTransfer.effectAllowed = 'move';
                },

                dragOver(e) {
                    e.preventDefault();
                    const container = e.currentTarget.parentElement;
                    const afterElement = this.getDragAfterElement(container, e.clientX, e.clientY);
                    const currentElement = e.currentTarget.closest('.image-item');

                    if (afterElement == null) {
                        container.appendChild(this.draggedElement);
                    } else {
                        container.insertBefore(this.draggedElement, afterElement);
                    }
                },

                drop(e) {
                    e.preventDefault();
                    this.updateOrder();
                },

                dragEnd(e) {
                    this.draggedElement.classList.remove('opacity-50', 'scale-95');
                    this.draggedElement = null;
                },

                getDragAfterElement(container, x, y) {
                    const draggableElements = [...container.querySelectorAll('.image-item:not(.opacity-50)')];

                    return draggableElements.reduce((closest, child) => {
                        const box = child.getBoundingClientRect();
                        const offsetX = x - box.left - box.width / 2;
                        const offsetY = y - box.top - box.height / 2;
                        const offset = Math.sqrt(offsetX * offsetX + offsetY * offsetY);

                        if (offset < closest.offset && offsetX < 0) {
                            return { offset: offset, element: child };
                        } else {
                            return closest;
                        }
                    }, { offset: Number.POSITIVE_INFINITY }).element;
                },

                updateOrder() {
                    const gallery = document.getElementById('sortable-gallery');
                    if (!gallery) return;

                    const imageItems = gallery.querySelectorAll('.image-item');
                    const order = [];

                    imageItems.forEach((item, index) => {
                        const id = item.getAttribute('data-id');
                        order.push({ id: parseInt(id), position: index + 1 });
                    });

                    @this.call('updateImageOrder', order);
                    this.showSuccessMessage();
                },

                showSuccessMessage() {
                    const message = document.createElement('div');
                    message.className = 'fixed bottom-4 right-4 z-50 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-lg transition-opacity';
                    message.innerHTML = '✓ Ordem das imagens atualizada!';
                    document.body.appendChild(message);

                    setTimeout(() => {
                        message.style.opacity = '0';
                        setTimeout(() => message.remove(), 300);
                    }, 2000);
                }
            }
        }
    </script>
@endpush

@push('styles')
    <style>
        .image-item {
            transition: transform 0.2s, opacity 0.2s;
        }

        .image-item:hover {
            transform: translateY(-2px);
        }

        .image-item.opacity-50 {
            opacity: 0.5;
        }

        .image-item.scale-95 {
            transform: scale(0.95);
        }
    </style>
@endpush
