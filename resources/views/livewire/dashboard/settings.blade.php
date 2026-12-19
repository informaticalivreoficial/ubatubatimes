<div
    x-data="{
        open: false,
        tab: @entangle('currentTab'),
        init() {
            if (!this.tab) this.tab = 'dados';

            this.$watch('tab', () => {
                this.$nextTick(() => {
                    setTimeout(() => {
                        const erroEl = [...document.querySelectorAll('[x-ref]')].find(el =>
                            el.querySelector('.erro-feedback')
                        );

                        if (erroEl) {
                            erroEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }, 50);
                });
            });
        }
    }"
    class="space-y-6"
>
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10 disabled:cursor-not-allowed disabled:opacity-60';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
        $errorClass = 'erro-feedback mt-1 block text-xs text-red-600';
        $readonlyClass = 'bg-slate-100/80 text-slate-500';
        $tabBase = 'inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-teal-500/30';
        $tabActive = 'bg-teal-600 text-white shadow-sm';
        $tabInactive = 'text-slate-500 hover:bg-slate-100 hover:text-slate-700';
        $sectionTitle = 'text-sm font-semibold text-slate-800';

        $imageFields = [
            [
                'field' => 'logo',
                'preview' => $logo,
                'title' => 'Logo do site',
                'width' => env('LOGOMARCA_WIDTH', 200),
                'height' => env('LOGOMARCA_HEIGHT', 100),
                'live' => true,
            ],
            [
                'field' => 'logo_admin',
                'preview' => $logo_admin,
                'title' => 'Logo do gerenciador',
                'width' => env('LOGOMARCA_GERENCIADOR_WIDTH', 200),
                'height' => env('LOGOMARCA_GERENCIADOR_HEIGHT', 100),
                'live' => false,
            ],
            [
                'field' => 'logo_footer',
                'preview' => $logo_footer,
                'title' => 'Logo do rodapé',
                'width' => env('LOGOMARCA_FOOTER_WIDTH', 200),
                'height' => env('LOGOMARCA_FOOTER_HEIGHT', 100),
                'live' => false,
            ],
            [
                'field' => 'favicon',
                'preview' => $favicon,
                'title' => 'Favicon',
                'width' => env('FAVEICON_WIDTH', 200),
                'height' => env('FAVEICON_HEIGHT', 100),
                'live' => false,
            ],
            [
                'field' => 'watermark',
                'preview' => $watermark,
                'title' => 'Marca d’água',
                'width' => env('MARCADAGUA_WIDTH', 200),
                'height' => env('MARCADAGUA_HEIGHT', 100),
                'live' => false,
            ],
            [
                'field' => 'metaimg',
                'preview' => $metaimg,
                'title' => 'Meta imagem',
                'width' => env('METAIMG_WIDTH', 200),
                'height' => env('METAIMG_HEIGHT', 100),
                'live' => false,
            ],
            [
                'field' => 'imgheader',
                'preview' => $imgheader,
                'title' => 'Topo do site',
                'width' => env('IMGHEADER_WIDTH', 200),
                'height' => env('IMGHEADER_HEIGHT', 100),
                'live' => false,
            ],
        ];
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Configurações</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-cog"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Configurações</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Dados do site, SEO, contato e identidade visual.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Abas --}}
    <div class="flex flex-wrap items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm">
        <button
            type="button"
            class="{{ $tabBase }}"
            :class="tab === 'dados' ? '{{ $tabActive }}' : '{{ $tabInactive }}'"
            @click="tab = 'dados'"
        >
            <i class="fas fa-building text-xs"></i>
            Dados
        </button>
        <button
            type="button"
            class="{{ $tabBase }}"
            :class="tab === 'seo' ? '{{ $tabActive }}' : '{{ $tabInactive }}'"
            @click="tab = 'seo'"
        >
            <i class="fas fa-search text-xs"></i>
            SEO
        </button>
        <button
            type="button"
            class="{{ $tabBase }}"
            :class="tab === 'contato' ? '{{ $tabActive }}' : '{{ $tabInactive }}'"
            @click="tab = 'contato'"
        >
            <i class="fas fa-phone-alt text-xs"></i>
            Contato
        </button>
        <button
            type="button"
            class="{{ $tabBase }}"
            :class="tab === 'imagens' ? '{{ $tabActive }}' : '{{ $tabInactive }}'"
            @click="tab = 'imagens'"
        >
            <i class="fas fa-images text-xs"></i>
            Imagens
        </button>
    </div>

    <form wire:submit.prevent="update" autocomplete="off" class="space-y-6">
        {{-- Aba Dados --}}
        <div x-show="tab === 'dados'" x-transition.opacity class="space-y-6">
            {{-- Identificação --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-globe text-xs"></i>
                    </span>
                    <h2 class="{{ $sectionTitle }}">Identificação do site</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div x-ref="configData_app_name">
                        <label for="app_name" class="{{ $labelClass }}">Nome do site <span class="text-red-500">*</span></label>
                        <input
                            type="text"
                            id="app_name"
                            wire:model="configData.app_name"
                            placeholder="Nome do site"
                            class="{{ $inputClass }} @error('configData.app_name') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                        >
                        @error('configData.app_name')
                            <span class="{{ $errorClass }}">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label for="domain" class="{{ $labelClass }}">URL do site</label>
                        <div class="flex items-stretch gap-2">
                            <input
                                type="text"
                                id="domain"
                                wire:model="configData.domain"
                                placeholder="https://www.seusite.com.br"
                                @disabled(!(\Illuminate\Support\Facades\Auth::user()->isAdmin() || \Illuminate\Support\Facades\Auth::user()->isSuperAdmin()))
                                class="{{ $inputClass }} @error('configData.domain') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                            >
                            <button
                                type="button"
                                @click.prevent="open = true"
                                title="Exibir QrCode do site"
                                class="flex w-12 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50/70 text-slate-500 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
                            >
                                <i class="fas fa-qrcode text-base"></i>
                            </button>
                        </div>
                        @error('configData.domain')
                            <span class="{{ $errorClass }}">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </section>

            {{-- Endereço --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-map-marker-alt text-xs"></i>
                    </span>
                    <h2 class="{{ $sectionTitle }}">Endereço</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div x-ref="configData_zipcode">
                        <label for="zipcode" class="{{ $labelClass }}">CEP <span class="text-red-500">*</span></label>
                        <input
                            type="text"
                            id="zipcode"
                            x-mask="99.999-999"
                            wire:model.lazy="configData.zipcode"
                            placeholder="00000-000"
                            class="{{ $inputClass }} @error('configData.zipcode') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                        >
                        @error('configData.zipcode')
                            <span class="{{ $errorClass }}">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label for="state" class="{{ $labelClass }}">Estado</label>
                        <input
                            type="text"
                            id="state"
                            wire:model="configData.state"
                            readonly
                            class="{{ $inputClass }} {{ $readonlyClass }}"
                        >
                    </div>

                    <div>
                        <label for="city" class="{{ $labelClass }}">Cidade</label>
                        <input
                            type="text"
                            id="city"
                            wire:model="configData.city"
                            readonly
                            class="{{ $inputClass }} {{ $readonlyClass }}"
                        >
                    </div>

                    <div>
                        <label for="street" class="{{ $labelClass }}">Rua</label>
                        <input
                            type="text"
                            id="street"
                            wire:model="configData.street"
                            readonly
                            class="{{ $inputClass }} {{ $readonlyClass }}"
                        >
                    </div>

                    <div>
                        <label for="neighborhood" class="{{ $labelClass }}">Bairro</label>
                        <input
                            type="text"
                            id="neighborhood"
                            wire:model="configData.neighborhood"
                            readonly
                            class="{{ $inputClass }} {{ $readonlyClass }}"
                        >
                    </div>

                    <div>
                        <label for="number" class="{{ $labelClass }}">Número</label>
                        <input
                            type="text"
                            id="number"
                            wire:model="configData.number"
                            placeholder="Número do endereço"
                            class="{{ $inputClass }}"
                        >
                    </div>

                    <div class="sm:col-span-2">
                        <label for="complement" class="{{ $labelClass }}">Complemento</label>
                        <input
                            type="text"
                            id="complement"
                            wire:model="configData.complement"
                            placeholder="Sala, andar, referência..."
                            class="{{ $inputClass }}"
                        >
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-400">
                    <i class="fas fa-info-circle mr-1 text-teal-500"></i>
                    Estado, cidade, rua e bairro são preenchidos automaticamente pelo CEP.
                </p>
            </section>

            {{-- Documento --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-file-invoice text-xs"></i>
                    </span>
                    <h2 class="{{ $sectionTitle }}">Dados cadastrais</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="cnpj" class="{{ $labelClass }}">CNPJ</label>
                        <input
                            type="text"
                            id="cnpj"
                            x-mask="99.999.999/9999-99"
                            wire:model="configData.cnpj"
                            placeholder="00.000.000/0000-00"
                            class="{{ $inputClass }}"
                        >
                    </div>

                    <div>
                        <label for="ie" class="{{ $labelClass }}">Inscrição Estadual</label>
                        <input
                            type="text"
                            id="ie"
                            wire:model="configData.ie"
                            placeholder="Inscrição Estadual"
                            class="{{ $inputClass }}"
                        >
                    </div>

                    <div>
                        <label for="init_date" class="{{ $labelClass }}">Ano de início</label>
                        <input
                            type="text"
                            id="init_date"
                            wire:model="configData.init_date"
                            placeholder="Ex.: 2010"
                            class="{{ $inputClass }}"
                        >
                    </div>
                </div>
            </section>

            {{-- Política e Termos --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-file-contract text-xs"></i>
                    </span>
                    <h2 class="{{ $sectionTitle }}">Documentos legais</h2>
                </div>

                <div class="space-y-5">
                    <div wire:ignore>
                        <label class="{{ $labelClass }}">Política de Privacidade</label>
                        <div class="overflow-hidden rounded-xl border border-slate-200">
                            <x-editor-quill
                                :value="$configData['privacy_policy'] ?? ''"
                                model="configData.privacy_policy"
                            />
                        </div>
                    </div>

                    <div wire:ignore>
                        <label class="{{ $labelClass }}">Termos e Condições</label>
                        <div class="overflow-hidden rounded-xl border border-slate-200">
                            <x-editor-quill
                                :value="$configData['terms_condicions'] ?? ''"
                                model="configData.terms_condicions"
                            />
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- Aba SEO --}}
        <div x-show="tab === 'seo'" x-cloak x-transition.opacity class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-search text-xs"></i>
                    </span>
                    <h2 class="{{ $sectionTitle }}">Descrição e MetaTags</h2>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="information" class="{{ $labelClass }}">Descrição do site</label>
                        <textarea
                            id="information"
                            rows="5"
                            wire:model="configData.information"
                            placeholder="Descreva o site em poucas linhas"
                            class="{{ $inputClass }} resize-y"
                        >{{ $configData['information'] ?? '' }}</textarea>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">MetaTags</label>
                        <div
                            x-data="{
                                tags: @entangle('tags'),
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
                            class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                        >
                            <div class="mb-2 flex min-h-[28px] flex-wrap gap-2">
                                <template x-for="(tag, index) in tags" :key="index">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700 ring-1 ring-teal-100">
                                        <span x-text="tag"></span>
                                        <button type="button" @click="removeTag(index)" class="text-teal-500 transition hover:text-red-600" aria-label="Remover tag">&times;</button>
                                    </span>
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
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-share-alt text-xs"></i>
                    </span>
                    <h2 class="{{ $sectionTitle }}">Redes sociais</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="facebook" class="{{ $labelClass }}">Facebook</label>
                        <input type="text" id="facebook" wire:model="configData.facebook" placeholder="https://facebook.com/..." class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="twitter" class="{{ $labelClass }}">Twitter / X</label>
                        <input type="text" id="twitter" wire:model="configData.twitter" placeholder="https://x.com/..." class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="youtube" class="{{ $labelClass }}">YouTube</label>
                        <input type="text" id="youtube" wire:model="configData.youtube" placeholder="https://youtube.com/..." class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="instagram" class="{{ $labelClass }}">Instagram</label>
                        <input type="text" id="instagram" wire:model="configData.instagram" placeholder="https://instagram.com/..." class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="linkedin" class="{{ $labelClass }}">LinkedIn</label>
                        <input type="text" id="linkedin" wire:model="configData.linkedin" placeholder="https://linkedin.com/..." class="{{ $inputClass }}">
                    </div>
                </div>

                <div class="mt-4 flex items-start gap-2 rounded-xl border border-sky-100 bg-sky-50/70 px-4 py-3 text-xs text-sky-800">
                    <i class="fas fa-info-circle mt-0.5 text-sky-500"></i>
                    <p>
                        Instagram e Facebook são atualizados automaticamente pela Meta Graph API.
                        Preencha abaixo apenas as redes sem integração (usado na página Anuncie).
                    </p>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="social_youtube_followers" class="{{ $labelClass }}">Seguidores no YouTube</label>
                        <input type="number" min="0" step="1" id="social_youtube_followers" wire:model="configData.social_youtube_followers" placeholder="Ex.: 12000" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="social_tiktok_followers" class="{{ $labelClass }}">Seguidores no TikTok</label>
                        <input type="number" min="0" step="1" id="social_tiktok_followers" wire:model="configData.social_tiktok_followers" placeholder="Ex.: 8000" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="social_x_followers" class="{{ $labelClass }}">Seguidores no X/Twitter</label>
                        <input type="number" min="0" step="1" id="social_x_followers" wire:model="configData.social_x_followers" placeholder="Ex.: 3000" class="{{ $inputClass }}">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-map-marked-alt text-xs"></i>
                    </span>
                    <div>
                        <h2 class="{{ $sectionTitle }}">Google Maps</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Copie o código de incorporação do Google Maps e cole abaixo.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <div>
                        <label for="inputDescription" class="{{ $labelClass }}">Código de incorporação</label>
                        <textarea
                            id="inputDescription"
                            rows="14"
                            wire:model="configData.maps_google"
                            placeholder="<iframe src=&quot;https://www.google.com/maps/embed?...&quot;></iframe>"
                            class="{{ $inputClass }} font-mono text-xs"
                        >{{ $configData['maps_google'] ?? '' }}</textarea>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">Pré-visualização</label>
                        <div class="mapa-google overflow-hidden rounded-xl border border-slate-200 bg-slate-50 [&_iframe]:h-full [&_iframe]:min-h-[320px] [&_iframe]:w-full">
                            {!! $configData['maps_google'] ?? '' !!}
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- Aba Contato --}}
        <div x-show="tab === 'contato'" x-cloak x-transition.opacity class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-phone-alt text-xs"></i>
                    </span>
                    <h2 class="{{ $sectionTitle }}">Informações de contato</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="phone" class="{{ $labelClass }}">Telefone fixo</label>
                        <input type="text" id="phone" x-mask="(99) 9999-9999" wire:model="configData.phone" placeholder="(00) 0000-0000" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="cell_phone" class="{{ $labelClass }}">Celular <span class="text-red-500">*</span></label>
                        <input type="text" id="cell_phone" x-mask="(99) 99999-9999" wire:model="configData.cell_phone" placeholder="(00) 00000-0000" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="whatsapp" class="{{ $labelClass }}">WhatsApp</label>
                        <input type="text" id="whatsapp" x-mask="(99) 99999-9999" wire:model="configData.whatsapp" placeholder="(00) 00000-0000" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="email" class="{{ $labelClass }}">E-mail</label>
                        <input type="text" id="email" wire:model="configData.email" placeholder="contato@seusite.com.br" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="additional_email" class="{{ $labelClass }}">E-mail adicional</label>
                        <input type="text" id="additional_email" wire:model="configData.additional_email" placeholder="Email alternativo" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="telegram" class="{{ $labelClass }}">Telegram</label>
                        <input type="text" id="telegram" wire:model="configData.telegram" placeholder="Telegram" class="{{ $inputClass }}">
                    </div>
                </div>
            </section>
        </div>

        {{-- Aba Imagens --}}
        <div x-show="tab === 'imagens'" x-cloak x-transition.opacity class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-image text-xs"></i>
                    </span>
                    <div>
                        <h2 class="{{ $sectionTitle }}">Identidade visual</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Envie as imagens respeitando as dimensões recomendadas para cada peça.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($imageFields as $image)
                        <div
                            class="flex flex-col rounded-2xl border border-slate-200 bg-slate-50/40 p-4"
                            x-data="{
                                preview: @js($image['preview']),
                                updatePreview(event) {
                                    const file = event.target.files[0];
                                    if (!file) return;

                                    const reader = new FileReader();
                                    reader.onload = (e) => { this.preview = e.target.result; };
                                    reader.readAsDataURL(file);
                                }
                            }"
                        >
                            <div class="mb-3 flex items-start justify-between gap-2">
                                <label for="{{ $image['field'] }}" class="text-sm font-semibold text-slate-800">
                                    {{ $image['title'] }}
                                </label>
                                <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500 ring-1 ring-slate-200">
                                    {{ $image['width'] }}x{{ $image['height'] }}px
                                </span>
                            </div>

                            <div class="relative flex min-h-[120px] items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white p-3">
                                <img
                                    :src="preview"
                                    alt="Pré-visualização de {{ $image['title'] }}"
                                    width="{{ $image['width'] }}"
                                    height="{{ $image['height'] }}"
                                    class="h-auto max-h-32 max-w-full rounded object-contain"
                                >

                                <div
                                    wire:loading
                                    wire:target="{{ $image['field'] }}"
                                    class="absolute inset-0 flex items-center justify-center bg-white/75 backdrop-blur-sm"
                                >
                                    <i class="fas fa-circle-notch fa-spin text-lg text-teal-500"></i>
                                </div>
                            </div>

                            <input
                                type="file"
                                id="{{ $image['field'] }}"
                                accept="image/*"
                                @change="updatePreview"
                                @if ($image['live'])
                                    wire:model.live="{{ $image['field'] }}"
                                @else
                                    wire:model.defer="{{ $image['field'] }}"
                                @endif
                                class="mt-3 block w-full cursor-pointer text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-teal-700 file:transition hover:file:bg-teal-100"
                            >

                            @error('configData.' . $image['field'])
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <p class="mt-3 text-xs text-slate-400">
                    <i class="fas fa-info-circle mr-1 text-teal-500"></i>
                    A logo do site é salva ao selecionar o arquivo; as demais imagens são salvas ao clicar em “Atualizar Configurações”.
                </p>
            </section>
        </div>

        {{-- Barra de ações --}}
        <div class="sticky bottom-0 z-30 -mx-4 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-[0_-4px_16px_-8px_rgba(15,23,42,0.15)] backdrop-blur sm:mx-0 sm:rounded-2xl sm:border sm:px-5">
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">
                    <i class="fas fa-info-circle mr-1 text-teal-500"></i>
                    As alterações passam a valer assim que você salvar.
                </p>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="update"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
                >
                    <span wire:loading.remove wire:target="update" class="inline-flex items-center gap-2">
                        <i class="fas fa-check text-xs"></i>
                        Atualizar Configurações
                    </span>
                    <span wire:loading wire:target="update" class="inline-flex items-center gap-2">
                        <i class="fas fa-spinner fa-spin text-xs"></i>
                        Salvando...
                    </span>
                </button>
            </div>
        </div>
    </form>

    {{-- Modal QrCode --}}
    <div
        x-show="open"
        x-cloak
        x-transition.opacity
        @keydown.escape.window="open = false"
        @click.self="open = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
        style="display: none;"
    >
        <div
            x-show="open"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl"
        >
            <div class="mb-4 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                        <i class="fas fa-qrcode text-sm"></i>
                    </span>
                    <h2 class="text-base font-bold text-slate-800">QrCode do site</h2>
                </div>
                <button
                    type="button"
                    @click="open = false"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                    aria-label="Fechar"
                >
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <div class="text-center">
                <p class="text-xs text-slate-500">Este QrCode direciona para:</p>
                <p class="mt-1 break-all text-sm font-semibold text-teal-700">
                    {{ $this->configData['domain'] ?? env('DESENVOLVEDOR_URL') }}
                </p>
                <div class="mt-4 flex justify-center rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                    <img
                        src="data:image/svg+xml;utf8,{{ rawurlencode($this->qrCodeSvg) }}"
                        alt="QrCode do site"
                        class="h-56 w-56"
                    >
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button
                    type="button"
                    @click="open = false"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                >
                    Fechar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.addEventListener('atualizado', function () {
        Swal.fire({
            title: 'Sucesso!',
            text: 'Configurações atualizadas com sucesso!',
            icon: 'success',
            timerProgressBar: true,
            showConfirmButton: false,
            timer: 3000
        });
    });
</script>
