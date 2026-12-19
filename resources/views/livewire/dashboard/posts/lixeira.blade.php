<div class="space-y-6">
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
        $typeLabels = [
            'noticia' => ['Notícia', 'bg-sky-50 text-sky-700 ring-sky-100'],
            'artigo' => ['Artigo', 'bg-violet-50 text-violet-700 ring-violet-100'],
            'pagina' => ['Página', 'bg-slate-100 text-slate-600 ring-slate-200'],
        ];
    @endphp

    <div
        x-data="{ showModal: false, imageUrl: '' }"
        class="space-y-6"
    >
        {{-- Cabeçalho --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                    <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                    <i class="fas fa-chevron-right text-[9px]"></i>
                    <a href="{{ route('posts.index') }}" class="transition hover:text-teal-600">Posts</a>
                    <i class="fas fa-chevron-right text-[9px]"></i>
                    <span class="text-slate-600">Lixeira</span>
                </nav>

                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-lg text-rose-500">
                        <i class="fas fa-trash"></i>
                    </span>
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-slate-800">Lixeira de Posts</h1>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $posts->total() }} {{ $posts->total() === 1 ? 'post na lixeira' : 'posts na lixeira' }}
                        </p>
                    </div>
                </div>
            </div>

            @if ($posts->total() > 0)
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <button
                        type="button"
                        wire:click="restoreAll"
                        wire:confirm="Restaurar todos os posts da lixeira?"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-100"
                    >
                        <i class="fas fa-trash-restore text-xs"></i>
                        Restaurar Todos
                    </button>

                    <button
                        type="button"
                        wire:click="emptyTrash"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-700 shadow-sm transition hover:bg-red-100"
                    >
                        <i class="fas fa-times text-xs"></i>
                        Esvaziar Lixeira
                    </button>
                </div>
            @endif
        </div>

        {{-- Filtros --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                <div class="min-w-0 flex-1">
                    <label class="{{ $labelClass }}">Pesquisar</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400">
                            <i class="fas fa-search text-sm"></i>
                        </span>
                        <input
                            type="search"
                            wire:model.live.debounce.400ms="search"
                            placeholder="Título, conteúdo ou slug..."
                            class="{{ $inputClass }} pl-10"
                        >
                    </div>
                </div>

                <div class="w-full sm:w-48">
                    <label class="{{ $labelClass }}">Tipo</label>
                    <select wire:model.live="filterType" class="{{ $inputClass }}">
                        <option value="">Todos os tipos</option>
                        <option value="noticia">Notícia</option>
                        <option value="artigo">Artigo</option>
                        <option value="pagina">Página</option>
                    </select>
                </div>

                <div class="w-full sm:w-48">
                    <label class="{{ $labelClass }}">Ordenar por</label>
                    <div class="flex items-center gap-2">
                        <select wire:model.live="sortField" class="{{ $inputClass }}">
                            <option value="deleted_at">Excluído em</option>
                            <option value="title">Título</option>
                            <option value="type">Tipo</option>
                        </select>
                        <button
                            type="button"
                            wire:click="toggleSortDirection"
                            title="{{ $sortDirection === 'asc' ? 'Ordem crescente' : 'Ordem decrescente' }}"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50/70 text-slate-500 transition hover:bg-white hover:text-teal-600"
                        >
                            <i class="fas fa-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"></i>
                        </button>
                    </div>
                </div>

                @if ($search !== '' || $filterType !== '')
                    <button
                        type="button"
                        wire:click="clearFilters"
                        class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 px-3.5 text-xs font-semibold text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                    >
                        <i class="fas fa-times text-xs"></i>
                        Limpar
                    </button>
                @endif
            </div>
        </div>

        {{-- Lista --}}
        <div class="space-y-3">
            @forelse ($posts as $post)
                @php
                    [$typeLabel, $typeClass] = $typeLabels[$post->type] ?? [$post->type, 'bg-slate-100 text-slate-600 ring-slate-200'];
                @endphp

                <article
                    wire:key="trashed-post-{{ $post->id }}"
                    class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:shadow-md sm:p-5"
                >
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
                        {{-- Capa --}}
                        <button
                            type="button"
                            @click="imageUrl = @js($post->nocover()); showModal = true"
                            class="group mx-auto h-20 w-28 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 lg:mx-0"
                            title="Ampliar imagem"
                        >
                            <img
                                src="{{ $post->cover() }}"
                                alt="{{ $post->title }}"
                                loading="lazy"
                                class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105"
                            >
                        </button>

                        {{-- Dados --}}
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="min-w-0 truncate text-sm font-semibold text-slate-800">
                                    {{ $post->title }}
                                </h2>

                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $typeClass }}">
                                    {{ $typeLabel }}
                                </span>
                            </div>

                            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                @if ($post->categoryObject)
                                    <span class="inline-flex items-center gap-1.5">
                                        <i class="fas fa-folder text-[10px] text-slate-400"></i>
                                        {{ $post->categoryObject->title }}
                                    </span>
                                @endif

                                @if ($post->userObject)
                                    <span class="inline-flex items-center gap-1.5">
                                        <i class="fas fa-user text-[10px] text-slate-400"></i>
                                        {{ $post->userObject->name }}
                                    </span>
                                @endif

                                <span class="inline-flex items-center gap-1.5 font-medium text-rose-600">
                                    <i class="fas fa-clock text-[10px]"></i>
                                    Excluído em {{ $post->deleted_at?->format('d/m/Y H:i') }}
                                </span>
                            </div>
                        </div>

                        {{-- Ações --}}
                        <div class="flex shrink-0 items-center justify-end gap-1.5">
                            <button
                                type="button"
                                wire:click="restore({{ $post->id }})"
                                title="Restaurar post"
                                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100"
                            >
                                <i class="fas fa-trash-restore text-[11px]"></i>
                                Restaurar
                            </button>

                            <button
                                type="button"
                                wire:click="forceDelete({{ $post->id }})"
                                title="Excluir permanentemente"
                                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-semibold text-red-700 transition hover:bg-red-100"
                            >
                                <i class="fas fa-times text-[11px]"></i>
                                Excluir
                            </button>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400">
                        <i class="fas fa-trash"></i>
                    </span>
                    <p class="mt-4 text-sm font-semibold text-slate-700">Lixeira vazia</p>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($search !== '' || $filterType !== '')
                            Nenhum post encontrado com os filtros aplicados.
                        @else
                            Posts excluídos aparecerão aqui antes da remoção definitiva.
                        @endif
                    </p>
                    @if ($search !== '' || $filterType !== '')
                        <button
                            type="button"
                            wire:click="clearFilters"
                            class="mt-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            <i class="fas fa-times text-xs"></i>
                            Limpar filtros
                        </button>
                    @endif
                </div>
            @endforelse

            {{-- Paginação infinita --}}
            @if ($posts->hasMorePages())
                <div
                    x-intersect="$wire.loadMore()"
                    wire:key="load-more-page-{{ $posts->currentPage() }}"
                    class="flex items-center justify-center gap-2 py-6 text-xs font-medium text-slate-400"
                >
                    <i class="fas fa-circle-notch fa-spin text-teal-500"></i>
                    Carregando mais posts...
                </div>
            @elseif ($posts->total() > 0)
                <p class="py-4 text-center text-xs text-slate-400">
                    Você chegou ao fim da lista — {{ $posts->total() }} {{ $posts->total() === 1 ? 'post' : 'posts' }}.
                </p>
            @endif
        </div>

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
</div>
