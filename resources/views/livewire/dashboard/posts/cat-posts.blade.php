<div class="space-y-6">
    @section('title', $title)

    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10';
        $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
        $typeLabels = [
            'artigo' => ['Artigo', 'bg-violet-50 text-violet-700 ring-violet-100'],
            'noticia' => ['Notícia', 'bg-sky-50 text-sky-700 ring-sky-100'],
            'pagina' => ['Página', 'bg-slate-100 text-slate-600 ring-slate-200'],
        ];
    @endphp

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <a href="{{ route('posts.index') }}" class="transition hover:text-teal-600">Posts</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Categorias</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-folder-tree"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Categorias</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $categories->total() }} {{ $categories->total() === 1 ? 'categoria principal' : 'categorias principais' }}
                    </p>
                </div>
            </div>
        </div>

        <button
            type="button"
            x-on:click="$dispatch('open-category-modal', { editId: null, categoryId: null })"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"
        >
            <i class="fas fa-plus text-xs"></i>
            Nova categoria
        </button>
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
                <label class="{{ $labelClass }}">Ordenar por</label>
                <div class="flex items-center gap-2">
                    <select wire:model.live="sortField" class="{{ $inputClass }}">
                        <option value="created_at">Cadastro</option>
                        <option value="title">Título</option>
                        <option value="type">Tipo</option>
                        <option value="status">Exibir</option>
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

            @if ($search !== '')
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

    {{-- Lista de categorias --}}
    <div class="space-y-3">
        @forelse ($categories as $category)
            @php
                [$typeLabel, $typeClass] = $typeLabels[$category->type] ?? [$category->type ?: '—', 'bg-slate-100 text-slate-600 ring-slate-200'];
                $children = $category->children->sortBy('title');
            @endphp

            <article
                wire:key="category-{{ $category->id }}"
                class="overflow-hidden rounded-2xl border shadow-sm transition hover:shadow-md {{ $category->status ? 'border-slate-200 bg-white' : 'border-amber-200 bg-amber-50/40' }}"
            >
                <div class="flex flex-col gap-4 p-4 sm:p-5 lg:flex-row lg:items-center">
                    {{-- Ícone --}}
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $category->status ? 'bg-teal-50 text-teal-600' : 'bg-amber-100 text-amber-700' }}">
                        <i class="fas fa-folder text-sm"></i>
                    </span>

                    {{-- Dados --}}
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="truncate text-sm font-semibold text-slate-800">{{ $category->title }}</h2>

                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $typeClass }}">
                                {{ $typeLabel }}
                            </span>

                            @if (!$category->status)
                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                    Oculta
                                </span>
                            @endif
                        </div>

                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fas fa-calendar text-[10px] text-slate-400"></i>
                                Criada em {{ $category->created_at?->format('d/m/Y') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fas fa-layer-group text-[10px] text-slate-400"></i>
                                {{ $children->count() }} {{ $children->count() === 1 ? 'subcategoria' : 'subcategorias' }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <i class="fas fa-newspaper text-[10px] text-slate-400"></i>
                                {{ $category->posts_count ?? 0 }} {{ ($category->posts_count ?? 0) === 1 ? 'post' : 'posts' }}
                            </span>
                        </div>
                    </div>

                    {{-- Exibir --}}
                    <div class="flex shrink-0 items-center gap-3">
                        <div class="flex items-center gap-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Exibir</span>
                            <x-forms.toggle
                                wire:key="status-switch-{{ $category->id }}"
                                wire:click="toggleStatus({{ $category->id }})"
                                :checked="$category->status"
                            />
                        </div>

                        {{-- Ações --}}
                        <div class="flex items-center gap-1.5">
                            <a
                                href="#"
                                data-parent-id="{{ $category->id }}"
                                x-on:click.prevent="$dispatch('open-category-modal', { categoryId: parseInt($el.dataset.parentId) })"
                                title="Criar subcategoria"
                                class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-600"
                            >
                                <i class="fas fa-plus text-xs"></i>
                            </a>

                            <a
                                href="#"
                                data-id="{{ $category->id }}"
                                x-on:click.prevent="$dispatch('open-category-modal', { editId: parseInt($el.dataset.id) })"
                                title="Editar categoria"
                                class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
                            >
                                <i class="fas fa-pen text-xs"></i>
                            </a>

                            <button
                                type="button"
                                wire:click="setDeleteId({{ $category->id }})"
                                title="Excluir categoria"
                                class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                            >
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Subcategorias --}}
                @if ($children->isNotEmpty())
                    <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-2 sm:px-5">
                        <ul class="divide-y divide-slate-100">
                            @foreach ($children as $subcategory)
                                <li
                                    wire:key="subcategory-{{ $subcategory->id }}"
                                    class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:pl-12"
                                >
                                    <div class="flex min-w-0 flex-1 items-center gap-2.5">
                                        <i class="fas fa-angle-double-right text-[11px] text-slate-300"></i>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-semibold text-slate-700">
                                                {{ $subcategory->title }}
                                                @if (!$subcategory->status)
                                                    <span class="ml-1 inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Oculta</span>
                                                @endif
                                            </p>
                                            <p class="mt-0.5 text-[11px] text-slate-400">
                                                Criada em {{ $subcategory->created_at?->format('d/m/Y') }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 sm:justify-end">
                                        <x-forms.toggle
                                            wire:key="status-switch-{{ $subcategory->id }}"
                                            wire:click="toggleStatus({{ $subcategory->id }})"
                                            :checked="$subcategory->status"
                                        />

                                        <div class="ml-2 flex items-center gap-1.5">
                                            <a
                                                href="#"
                                                data-edit-id="{{ $subcategory->id }}"
                                                x-on:click.prevent="$dispatch('open-category-modal', { editId: parseInt($el.dataset.editId) })"
                                                title="Editar subcategoria"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
                                            >
                                                <i class="fas fa-pen text-[11px]"></i>
                                            </a>

                                            <button
                                                type="button"
                                                wire:click="setDeleteId({{ $subcategory->id }})"
                                                title="Excluir subcategoria"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                                            >
                                                <i class="fas fa-trash text-[11px]"></i>
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400">
                    <i class="fas fa-folder-tree"></i>
                </span>
                <p class="mt-4 text-sm font-semibold text-slate-700">Nenhuma categoria encontrada</p>
                <p class="mt-1 text-xs text-slate-500">
                    @if ($search !== '')
                        Tente ajustar a pesquisa ou limpar o filtro.
                    @else
                        Clique em “Nova categoria” para começar.
                    @endif
                </p>
                @if ($search !== '')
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
        @if ($categories->hasMorePages())
            <div
                x-intersect="$wire.loadMore()"
                wire:key="load-more-page-{{ $categories->currentPage() }}"
                class="flex items-center justify-center gap-2 py-6 text-xs font-medium text-slate-400"
            >
                <i class="fas fa-circle-notch fa-spin text-teal-500"></i>
                Carregando mais categorias...
            </div>
        @elseif ($categories->total() > 0)
            <p class="py-4 text-center text-xs text-slate-400">
                Você chegou ao fim da lista — {{ $categories->total() }} {{ $categories->total() === 1 ? 'categoria' : 'categorias' }}.
            </p>
        @endif
    </div>

    {{-- Modal de categoria --}}
    <div
        x-data="{ open: false }"
        x-on:open-category-modal.window="
            open = true;
            Livewire.dispatch('loadCategory', { payload: $event.detail })
        "
        x-on:category-saved.window="open = false"
        x-show="open"
        x-cloak
        x-transition.opacity
        @keydown.escape.window="open = false; Livewire.dispatch('resetForm')"
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
    >
        <div
            @click.self="open = false; Livewire.dispatch('resetForm')"
            class="max-h-[90vh] w-full max-w-lg overflow-y-auto"
        >
            <div class="rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <livewire:dashboard.posts.cat-post-form />
                <div class="flex justify-end border-t border-slate-100 bg-slate-50/70 px-6 py-4">
                    <button
                        type="button"
                        x-on:click="open = false; Livewire.dispatch('resetForm')"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                    >
                        Fechar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
