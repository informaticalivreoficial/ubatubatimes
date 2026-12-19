<div
    x-data="{
        tab: @entangle('currentTab'),
        init() {
            if (!this.tab) this.tab = 'dados';
        }
    }"
    class="space-y-6"
>
    @section('title', $titlee)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
        $errorClass = 'mt-1 block text-xs text-red-600';
        $tabBase = 'inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-teal-500/30';
        $tabActive = 'bg-teal-600 text-white shadow-sm';
        $tabInactive = 'text-slate-500 hover:bg-slate-100 hover:text-slate-700';
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <a href="{{ route('posts.index') }}" class="transition hover:text-teal-600">Posts</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">{{ $post->exists ? 'Editar' : 'Cadastrar' }}</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-newspaper"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">
                        {{ $post->exists ? 'Editar Post' : 'Cadastrar Post' }}
                    </h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $post->exists ? 'Atualize os dados do post e salve ou publique as alterações.' : 'Preencha os dados do post e salve como rascunho ou publique.' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @if ($post->exists && $post->slug)
                @php
                    $previewRoute = match ($post->type) {
                        'artigo' => 'web.blog.artigo',
                        'noticia' => 'web.noticia',
                        default => null,
                    };
                @endphp
                @if ($previewRoute && Route::has($previewRoute))
                    <a
                        target="_blank"
                        rel="noopener"
                        href="{{ route($previewRoute, $post->slug) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-sky-200 hover:bg-sky-50 hover:text-sky-700"
                    >
                        <i class="fas fa-eye text-xs"></i>
                        Ver no site
                    </a>
                @endif
            @endif

            <a
                wire:navigate
                href="{{ route('posts.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
            >
                <i class="fas fa-arrow-left text-xs"></i>
                Voltar
            </a>
        </div>
    </div>

    <form wire:submit.prevent="save" autocomplete="off" class="space-y-6">
        {{-- Abas --}}
        <div class="flex flex-wrap items-center gap-1.5 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm">
            <button
                type="button"
                class="{{ $tabBase }}"
                :class="tab === 'dados' ? '{{ $tabActive }}' : '{{ $tabInactive }}'"
                @click="tab = 'dados'"
            >
                <i class="fas fa-file-alt text-xs"></i>
                Dados
            </button>
            <button
                type="button"
                class="{{ $tabBase }}"
                :class="tab === 'imagens' ? '{{ $tabActive }}' : '{{ $tabInactive }}'"
                @click="tab = 'imagens'"
            >
                <i class="fas fa-images text-xs"></i>
                Imagens
                @if (($post->images ?? collect())->count() > 0 || count($images ?? []) > 0)
                    <span
                        class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                        :class="tab === 'imagens' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600'"
                    >
                        {{ ($post->images ?? collect())->count() + count($images ?? []) }}
                    </span>
                @endif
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
        </div>

        {{-- Aba Dados --}}
        <div x-show="tab === 'dados'" x-transition.opacity class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                {{-- Identificação --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                            <i class="fas fa-pen-nib text-xs"></i>
                        </span>
                        <h2 class="text-sm font-semibold text-slate-800">Identificação</h2>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="title" class="{{ $labelClass }}">Título <span class="text-red-500">*</span></label>
                            <input
                                id="title"
                                type="text"
                                wire:model="title"
                                placeholder="Título do post"
                                class="{{ $inputClass }} @error('title') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                            >
                            @error('title')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label for="autor" class="{{ $labelClass }}">Autor <span class="text-red-500">*</span></label>
                            <select
                                id="autor"
                                wire:model="autor"
                                class="{{ $inputClass }} @error('autor') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                            >
                                <option value="">Selecione um autor</option>
                                @forelse ($autores as $autorItem)
                                    <option value="{{ $autorItem->id }}">{{ $autorItem->name }}</option>
                                @empty
                                    <option value="{{ auth()->id() }}" selected>{{ auth()->user()->name }}</option>
                                @endforelse
                            </select>
                            @error('autor')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label for="type" class="{{ $labelClass }}">Tipo <span class="text-red-500">*</span></label>
                            <select
                                id="type"
                                wire:model.live="type"
                                class="{{ $inputClass }} @error('type') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                            >
                                <option value="">Selecione</option>
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label for="category" class="{{ $labelClass }}">Categoria <span class="text-red-500">*</span></label>
                            <select
                                id="category"
                                wire:model="category"
                                @disabled(!$type)
                                class="{{ $inputClass }} disabled:cursor-not-allowed disabled:opacity-60 @error('category') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                            >
                                <option value="">{{ $type ? 'Selecione uma categoria' : 'Selecione o tipo primeiro' }}</option>
                                @if ($type && isset($categories))
                                    @foreach ($categories as $cat)
                                        <option value="" disabled class="font-semibold">{{ $cat->title }}</option>
                                        @if ($cat->children->isNotEmpty())
                                            @foreach ($cat->children as $child)
                                                <option value="{{ $child->id }}">&nbsp;&nbsp;└─ {{ $child->title }}</option>
                                            @endforeach
                                        @endif
                                    @endforeach
                                @endif
                            </select>
                            @error('category')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                            @if ($type)
                                <p class="mt-1 text-xs text-slate-400">Selecione uma subcategoria.</p>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- Conteúdo --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                            <i class="fas fa-align-left text-xs"></i>
                        </span>
                        <h2 class="text-sm font-semibold text-slate-800">Conteúdo</h2>
                    </div>

                    @error('content')
                        <p class="mb-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <x-editor-quill
                            :value="$this->content"
                            model="content"
                        />
                    </div>
                </section>
            </div>

            {{-- Publicação --}}
            <div class="space-y-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                            <i class="fas fa-clock text-xs"></i>
                        </span>
                        <h2 class="text-sm font-semibold text-slate-800">Publicação</h2>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="datepicker" class="{{ $labelClass }}">Data de Publicação</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400">
                                    <i class="fas fa-calendar text-sm"></i>
                                </span>
                                <input
                                    type="text"
                                    id="datepicker"
                                    wire:model="publish_at"
                                    placeholder="dd/mm/aaaa"
                                    class="{{ $inputClass }} pl-10 @error('publish_at') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                                >
                            </div>
                            @error('publish_at')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label for="comments" class="{{ $labelClass }}">Permitir Comentários?</label>
                            <select id="comments" wire:model="comments" class="{{ $inputClass }}">
                                <option value="1">Sim</option>
                                <option value="0">Não</option>
                            </select>
                            @error('comments')
                                <span class="{{ $errorClass }}">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-3 text-xs text-slate-500">
                            <p class="flex items-center gap-1.5">
                                <i class="fas fa-info-circle text-teal-500"></i>
                                @if ($post->exists)
                                    Status atual:
                                    <span class="font-semibold {{ $post->status ? 'text-emerald-600' : 'text-amber-600' }}">
                                        {{ $post->status ? 'Publicado' : 'Rascunho' }}
                                    </span>
                                @else
                                    Use os botões abaixo para salvar como rascunho ou publicar.
                                @endif
                            </p>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- Aba Imagens --}}
        <div x-show="tab === 'imagens'" x-transition.opacity class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-camera text-xs"></i>
                    </span>
                    <h2 class="text-sm font-semibold text-slate-800">Galeria de Imagens</h2>
                </div>

                <div class="max-w-xl">
                    <label for="thumb_caption" class="{{ $labelClass }}">Legenda da Imagem de Capa</label>
                    <input
                        id="thumb_caption"
                        type="text"
                        wire:model="thumb_caption"
                        placeholder="Ex.: Vista da Praia do Tenório"
                        class="{{ $inputClass }} @error('thumb_caption') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                    >
                    @error('thumb_caption')
                        <span class="{{ $errorClass }}">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mt-5 border-t border-slate-100 pt-5">
                    <label class="{{ $labelClass }}">Upload de imagens</label>
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4">
                        <input
                            type="file"
                            wire:model="images"
                            multiple
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full cursor-pointer text-sm text-slate-600 file:mr-4 file:rounded-xl file:border-0 file:bg-teal-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-teal-700 file:transition hover:file:bg-teal-100"
                        >
                        <p class="mt-2 text-xs text-slate-400">
                            Formatos aceitos: JPG, PNG e WebP (até 4MB por imagem). Imagens HEIC do iPhone não são aceitas.
                        </p>
                        <div wire:loading wire:target="images" class="mt-2 flex items-center gap-2 text-xs font-medium text-teal-600">
                            <i class="fas fa-circle-notch fa-spin"></i>
                            Enviando imagens...
                        </div>
                    </div>
                    @error('images.*')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div x-data="{ showModal: false, imageUrl: null }" class="mt-5">
                    <div class="flex flex-wrap gap-4">
                        {{-- Imagens já salvas --}}
                        @foreach ($post->images ?? [] as $savedImage)
                            <div class="group relative h-32 w-32 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 {{ $savedImage->cover ? 'ring-2 ring-teal-500 ring-offset-2' : '' }}">
                                <img
                                    src="{{ Storage::url($savedImage->path) }}"
                                    alt="Imagem do post"
                                    class="h-full w-full cursor-pointer object-cover transition-transform duration-200 group-hover:scale-105"
                                    @click="showModal = true; imageUrl = '{{ Storage::url($savedImage->path) }}'"
                                >

                                @if ($savedImage->cover)
                                    <span class="absolute left-1.5 top-1.5 inline-flex items-center gap-1 rounded-full bg-teal-600 px-2 py-0.5 text-[10px] font-semibold text-white shadow">
                                        <i class="fas fa-star text-[9px]"></i>
                                        Capa
                                    </span>
                                @endif

                                <button
                                    type="button"
                                    wire:click="removeSavedImage({{ $savedImage->id }})"
                                    title="Excluir imagem"
                                    class="absolute right-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-white/90 text-[10px] text-red-600 shadow transition hover:bg-red-600 hover:text-white"
                                >
                                    <i class="fas fa-times"></i>
                                </button>

                                <button
                                    type="button"
                                    wire:click="toggleCover({{ $savedImage->id }})"
                                    class="absolute inset-x-1.5 bottom-1.5 rounded-lg bg-slate-900/65 px-2 py-1 text-[10px] font-semibold text-white backdrop-blur-sm transition hover:bg-slate-900/85"
                                >
                                    {{ $savedImage->cover ? 'Remover capa' : 'Definir capa' }}
                                </button>
                            </div>
                        @endforeach

                        {{-- Imagens recém-uploadadas --}}
                        @foreach ($images as $index => $image)
                            <div class="group relative h-32 w-32 overflow-hidden rounded-xl border border-dashed border-teal-300 bg-slate-50">
                                <img
                                    src="{{ $image->temporaryUrl() }}"
                                    alt="Pré-visualização"
                                    class="h-full w-full cursor-pointer object-cover transition-transform duration-200 group-hover:scale-105"
                                    @click="showModal = true; imageUrl = '{{ $image->temporaryUrl() }}'"
                                >
                                <span class="absolute bottom-1.5 left-1.5 inline-flex items-center rounded-full bg-amber-500 px-2 py-0.5 text-[10px] font-semibold text-white shadow">
                                    Nova
                                </span>
                                <button
                                    type="button"
                                    wire:click="removeTempImage({{ $index }})"
                                    title="Remover imagem"
                                    class="absolute right-1.5 top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-white/90 text-[10px] text-red-600 shadow transition hover:bg-red-600 hover:text-white"
                                >
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    @if (($post->images ?? collect())->isEmpty() && count($images ?? []) === 0)
                        <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50/50 p-6 text-center">
                            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm">
                                <i class="fas fa-images"></i>
                            </span>
                            <p class="mt-2 text-xs text-slate-500">Nenhuma imagem enviada ainda.</p>
                        </div>
                    @endif

                    <p class="mt-3 text-xs text-slate-400">
                        A primeira imagem sem capa definida será usada como capa. Clique em uma imagem para ampliar.
                    </p>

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
                                alt="Imagem do post"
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

        {{-- Aba SEO --}}
        <div x-show="tab === 'seo'" x-transition.opacity class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                        <i class="fas fa-search text-xs"></i>
                    </span>
                    <h2 class="text-sm font-semibold text-slate-800">SEO e MetaTags</h2>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="excerpt" class="{{ $labelClass }}">Headline</label>
                        <input
                            id="excerpt"
                            type="text"
                            wire:model="excerpt"
                            placeholder="Resumo curto exibido em listagens e redes sociais"
                            class="{{ $inputClass }} @error('excerpt') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                        >
                        @error('excerpt')
                            <span class="{{ $errorClass }}">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label for="metaDescription" class="{{ $labelClass }}">Meta Descrição</label>
                        <textarea
                            id="metaDescription"
                            rows="5"
                            wire:model="metaDescription"
                            placeholder="Descrição para mecanismos de busca (até 255 caracteres)"
                            class="{{ $inputClass }} resize-y @error('metaDescription') border-red-300 focus:border-red-500 focus:ring-red-500/10 @enderror"
                        ></textarea>
                        @error('metaDescription')
                            <span class="{{ $errorClass }}">{{ $message }}</span>
                        @enderror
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
                        <p class="mt-1 text-xs text-slate-400">
                            Pressione Enter para adicionar cada tag. Elas são usadas nas MetaTags da página.
                        </p>
                    </div>
                </div>
            </section>
        </div>

        {{-- Barra de ações --}}
        <div class="sticky bottom-0 z-30 -mx-4 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-[0_-4px_16px_-8px_rgba(15,23,42,0.15)] backdrop-blur sm:mx-0 sm:rounded-2xl sm:border sm:px-5">
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">
                    <i class="fas fa-info-circle mr-1 text-teal-500"></i>
                    Rascunhos ficam ocultos no site até serem publicados.
                </p>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <button
                        type="button"
                        wire:click="save('draft')"
                        wire:loading.attr="disabled"
                        wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700 disabled:cursor-wait disabled:opacity-70"
                    >
                        <i class="fas fa-save text-xs"></i>
                        {{ $post->exists ? 'Atualizar Rascunho' : 'Salvar Rascunho' }}
                    </button>

                    <button
                        type="button"
                        wire:click="save('published')"
                        wire:loading.attr="disabled"
                        wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
                    >
                        <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">
                            <i class="fas fa-check-circle text-xs"></i>
                            {{ $post->exists ? 'Atualizar e Publicar' : 'Salvar e Publicar' }}
                        </span>
                        <span wire:loading wire:target="save" class="inline-flex items-center gap-2">
                            <i class="fas fa-spinner fa-spin text-xs"></i>
                            Salvando...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    let fp = null;

    function initFlatpickr() {
        const input = document.getElementById('datepicker');
        if (!input) return;

        if (fp) {
            fp.destroy();
        }

        fp = flatpickr(input, {
            dateFormat: "d/m/Y",
            allowInput: true,
            maxDate: "today",

            defaultDate: input.value
                ? input.value.split('-').reverse().join('/')
                : null,

            onChange: function (selectedDates, dateStr, instance) {
                input.value = instance.formatDate(selectedDates[0], 'd/m/Y');
                input.dispatchEvent(new Event('input'));
            }
        });
    }

    document.addEventListener("livewire:load", initFlatpickr);
    document.addEventListener("livewire:navigated", initFlatpickr);
</script>
