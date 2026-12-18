<div
    class="space-y-6"
    x-data="{ showModal: false, imageUrl: '' }"
>
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Posts</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-newspaper"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Posts</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $posts->total() }} {{ $posts->total() === 1 ? 'post encontrado' : 'posts encontrados' }}
                    </p>
                </div>
            </div>
        </div>

        <a
            wire:navigate
            href="{{ route('posts.create') }}"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"
        >
            <i class="fas fa-plus text-xs"></i>
            Cadastrar Novo
        </a>
    </div>

    {{-- Filtros --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-3 xl:flex-row xl:items-end">
            <div class="min-w-0 flex-1">
                <label class="{{ $labelClass }}">Pesquisar</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400">
                        <i class="fas fa-search text-sm"></i>
                    </span>
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        placeholder="Título, conteúdo, slug ou tags..."
                        class="{{ $inputClass }} pl-10"
                    >
                </div>
            </div>

            <div class="w-full sm:w-36">
                <label class="{{ $labelClass }}">Status</label>
                <select wire:model.live="filterStatus" class="{{ $inputClass }}">
                    <option value="">Todos</option>
                    <option value="published">Publicados</option>
                    <option value="draft">Rascunhos</option>
                </select>
            </div>

            <div class="w-full sm:w-36">
                <label class="{{ $labelClass }}">Tipo</label>
                <select wire:model.live="filterType" class="{{ $inputClass }}">
                    <option value="">Todos</option>
                    <option value="artigo">Artigo</option>
                    <option value="noticia">Notícia</option>
                    <option value="pagina">Página</option>
                </select>
            </div>

            <div class="w-full sm:w-44">
                <label class="{{ $labelClass }}">Autor</label>
                <select wire:model.live="filterAutor" class="{{ $inputClass }}">
                    <option value="">Todos</option>
                    @foreach($autores as $autor)
                        <option value="{{ $autor->id }}">{{ $autor->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-48">
                <label class="{{ $labelClass }}">Categoria</label>
                <select wire:model.live="filterCategory" class="{{ $inputClass }}">
                    <option value="">Todas</option>
                    @foreach($categories as $category)
                        @if ($category->children->isEmpty())
                            <option value="{{ $category->id }}">{{ $category->title }}</option>
                        @else
                            <optgroup label="{{ $category->title }}">
                                <option value="{{ $category->id }}">{{ $category->title }}</option>
                                @foreach ($category->children as $child)
                                    <option value="{{ $child->id }}">&nbsp;&nbsp;{{ $child->title }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-48">
                <label class="{{ $labelClass }}">Ordenar por</label>
                <div class="flex items-center gap-2">
                    <select wire:model.live="sortField" class="{{ $inputClass }}">
                        <option value="created_at">Cadastro</option>
                        <option value="publish_at">Publicação</option>
                        <option value="title">Título</option>
                        <option value="views">Visualizações</option>
                        <option value="status">Status</option>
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

            @if ($search !== '' || $filterType !== '' || $filterAutor !== '' || $filterStatus !== '' || $filterCategory !== '')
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

    {{-- Lista de posts --}}
    <div class="space-y-3">
        @forelse ($posts as $post)
            @php
                $typeLabels = [
                    'noticia' => ['Notícia', 'bg-sky-50 text-sky-700 ring-sky-100'],
                    'artigo' => ['Artigo', 'bg-violet-50 text-violet-700 ring-violet-100'],
                    'pagina' => ['Página', 'bg-slate-100 text-slate-600 ring-slate-200'],
                ];
                [$typeLabel, $typeClass] = $typeLabels[$post->type] ?? [$post->type, 'bg-slate-100 text-slate-600 ring-slate-200'];

                $previewRoute = match ($post->type) {
                    'artigo' => 'web.blog.artigo',
                    'noticia' => 'web.noticia',
                    default => null,
                };

                $previewUrl = $previewRoute && Route::has($previewRoute) && $post->slug
                    ? route($previewRoute, $post->slug)
                    : null;
            @endphp

            <article
                wire:key="post-{{ $post->id }}"
                class="rounded-2xl border p-4 shadow-sm transition hover:shadow-md sm:p-5 {{ $post->status ? 'border-slate-200 bg-white' : 'border-amber-200 bg-amber-50/40' }}"
            >
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
                    {{-- Capa --}}
                    <button
                        type="button"
                        @click="imageUrl = @js($post->nocover()); showModal = true"
                        class="group mx-auto h-24 w-36 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 lg:mx-0"
                        title="Ampliar imagem"
                    >
                        <img
                            src="{{ $post->cover() }}"
                            alt="{{ $post->title }}"
                            loading="lazy"
                            class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105"
                        >
                    </button>

                    {{-- Dados principais --}}
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                wire:navigate
                                href="{{ route('posts.edit', $post->id) }}"
                                class="min-w-0 truncate text-sm font-semibold text-slate-800 transition hover:text-teal-700"
                            >
                                {{ $post->title }}
                            </a>

                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $typeClass }}">
                                {{ $typeLabel }}
                            </span>

                            @if ($post->highlight)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-amber-100" title="Destaque">
                                    <i class="fas fa-star text-[10px]"></i>
                                    Destaque
                                </span>
                            @endif

                            @if (!$post->status)
                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                    Rascunho
                                </span>
                            @endif
                        </div>

                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                            @if ($post->categoryObject)
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fas fa-folder text-[10px] text-slate-400"></i>
                                    {{ $post->categoryObject->title }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fas fa-folder text-[10px] text-slate-400"></i>
                                    N/D
                                </span>
                            @endif

                            @if ($post->userObject)
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fas fa-user text-[10px] text-slate-400"></i>
                                    {{ $post->userObject->name }}
                                </span>
                            @endif

                            <span class="inline-flex items-center gap-1.5">
                                <i class="fas fa-calendar text-[10px] text-slate-400"></i>
                                @if ($post->publish_at)
                                    {{ \Carbon\Carbon::parse($post->publish_at)->format('d/m/Y') }}
                                @elseif ($post->created_at)
                                    {{ $post->created_at->format('d/m/Y') }}
                                @endif
                            </span>
                        </div>
                    </div>

                    {{-- Métricas --}}
                    <div class="flex shrink-0 items-center justify-around gap-4 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 lg:justify-center lg:gap-6">
                        <div class="text-center">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Views</p>
                            <p class="mt-0.5 text-sm font-bold text-slate-700">{{ number_format((int) ($post->views ?? 0), 0, ',', '.') }}</p>
                        </div>
                        <div class="h-8 w-px bg-slate-200"></div>
                        <div class="text-center">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Imagens</p>
                            <p class="mt-0.5 text-sm font-bold text-slate-700">{{ $post->images->count() }}</p>
                        </div>
                        <div class="h-8 w-px bg-slate-200"></div>
                        <div class="flex flex-col items-center gap-1">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Publicado</p>
                            <x-forms.toggle
                                wire:key="status-switch-{{ $post->id }}"
                                wire:click="toggleStatus({{ $post->id }})"
                                :checked="$post->status"
                            />
                        </div>
                    </div>

                    {{-- Ações --}}
                    <div class="flex shrink-0 items-center justify-end gap-1.5">
                        @if ($previewUrl)
                            <a
                                target="_blank"
                                rel="noopener"
                                href="{{ $previewUrl }}"
                                title="Visualizar no site"
                                class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-sky-200 hover:bg-sky-50 hover:text-sky-600"
                            >
                                <i class="fas fa-eye text-xs"></i>
                            </a>
                        @endif

                        <a
                            wire:navigate
                            title="Editar Post"
                            href="{{ route('posts.edit', $post->id) }}"
                            class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
                        >
                            <i class="fas fa-pen text-xs"></i>
                        </a>

                        <button
                            type="button"
                            wire:click="setDeleteId({{ $post->id }})"
                            title="Excluir Post"
                            class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                        >
                            <i class="fas fa-trash text-xs"></i>
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400">
                    <i class="fas fa-newspaper"></i>
                </span>
                <p class="mt-4 text-sm font-semibold text-slate-700">Nenhum post encontrado</p>
                <p class="mt-1 text-xs text-slate-500">
                    @if ($search !== '' || $filterType !== '' || $filterAutor !== '' || $filterStatus !== '' || $filterCategory !== '')
                        Tente ajustar os filtros ou limpar a pesquisa.
                    @else
                        Clique em “Cadastrar Novo” para criar a primeira publicação.
                    @endif
                </p>
                @if ($search !== '' || $filterType !== '' || $filterAutor !== '' || $filterStatus !== '' || $filterCategory !== '')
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
