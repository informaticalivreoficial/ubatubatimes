<div
    class="space-y-6"
    x-data="{ showModal: false, imageUrl: '' }"
>
    @section('title', $title)

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Empresas</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-building"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Empresas</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $companies->total() }} {{ $companies->total() === 1 ? 'empresa encontrada' : 'empresas encontradas' }}
                    </p>
                </div>
            </div>
        </div>

        <a
            href="{{ route('companies.create') }}"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"
        >
            <i class="fas fa-plus text-xs"></i>
            Cadastrar Novo
        </a>
    </div>

    {{-- Filtros --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-3 xl:flex-row xl:items-end">
            {{-- Pesquisa --}}
            <div class="min-w-0 flex-1">
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Pesquisar
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-slate-400">
                        <i class="fas fa-search text-sm"></i>
                    </span>
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        placeholder="Nome fantasia, razão social, e-mail ou responsável..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                    >
                </div>
            </div>

            {{-- Status --}}
            <div class="w-full sm:w-40">
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Status
                </label>
                <select
                    wire:model.live="status"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                >
                    <option value="">Todos</option>
                    <option value="active">Ativas</option>
                    <option value="inactive">Inativas</option>
                </select>
            </div>

            {{-- Categoria --}}
            <div class="w-full sm:w-52">
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Categoria
                </label>
                <select
                    wire:model.live="category"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                >
                    <option value="">Todas</option>
                    @foreach ($categories as $cat)
                        @if ($cat->children->isEmpty())
                            <option value="{{ $cat->id }}">{{ $cat->title }}</option>
                        @else
                            <optgroup label="{{ $cat->title }}">
                                <option value="{{ $cat->id }}">{{ $cat->title }}</option>
                                @foreach ($cat->children as $child)
                                    <option value="{{ $child->id }}">&nbsp;&nbsp;{{ $child->title }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </div>

            {{-- Plano --}}
            <div class="w-full sm:w-44">
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Plano
                </label>
                <select
                    wire:model.live="plan"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                >
                    <option value="">Todos</option>
                    <option value="none">Sem plano</option>
                    @foreach ($plans as $planOption)
                        <option value="{{ $planOption->id }}">{{ $planOption->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Ordenação --}}
            <div class="w-full sm:w-48">
                <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">
                    Ordenar por
                </label>
                <div class="flex items-center gap-2">
                    <select
                        wire:model.live="sortField"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-teal-500 focus:bg-white focus:ring-4 focus:ring-teal-500/10"
                    >
                        <option value="alias_name">Nome fantasia</option>
                        <option value="social_name">Razão social</option>
                        <option value="responsable_name">Responsável</option>
                        <option value="views">Visualizações</option>
                        <option value="created_at">Cadastro</option>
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

            @if ($search !== '' || $status !== '' || $category !== '' || $plan !== '')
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

    {{-- Lista de empresas --}}
    <div class="space-y-3">
        @forelse ($companies as $company)
            @php
                $plan = $company->effectivePlan();
                $isPaidPlan = $plan && !$plan->isFree();
                $expired = $company->plan_expires_at
                    && $company->plan_expires_at->isPast()
                    && $company->companyPlan
                    && !$company->companyPlan->isFree();
            @endphp

            <article
                wire:key="company-{{ $company->id }}"
                class="rounded-2xl border p-4 shadow-sm transition hover:shadow-md sm:p-5 {{ $company->status ? 'border-slate-200 bg-white' : 'border-amber-200 bg-amber-50/40' }}"
            >
                <div class="flex flex-col gap-4 xl:flex-row xl:items-center">
                    {{-- Logo --}}
                    <button
                        type="button"
                        @click="imageUrl = @js($company->getlogo()); showModal = true"
                        class="group mx-auto flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 transition hover:border-teal-300 xl:mx-0"
                        title="Ampliar logomarca"
                    >
                        <img
                            src="{{ $company->getlogo() }}"
                            alt="{{ $company->alias_name }}"
                            class="h-full w-full object-contain p-1.5 transition-transform duration-200 group-hover:scale-105"
                            loading="lazy"
                        >
                    </button>

                    {{-- Dados principais --}}
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="truncate text-sm font-semibold text-slate-800">
                                {{ $company->alias_name ?: 'Empresa sem nome' }}
                            </h2>

                            @if ($company->isVerified())
                                <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 ring-1 ring-sky-100" title="Empresa verificada">
                                    <i class="fas fa-check-circle text-[10px]"></i>
                                    Verificada
                                </span>
                            @endif

                            @if ($company->highlight)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-amber-100" title="Destaque">
                                    <i class="fas fa-star text-[10px]"></i>
                                    Destaque
                                </span>
                            @endif

                            @if (!$company->status)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                    Inativa
                                </span>
                            @endif
                        </div>

                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                            @if ($company->categoriaObject)
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fas fa-tag text-[10px] text-slate-400"></i>
                                    {{ $company->categoriaObject->title }}
                                    @if ($company->subcategoriaObject)
                                        <span class="text-slate-300">/</span>
                                        {{ $company->subcategoriaObject->title }}
                                    @endif
                                </span>
                            @endif

                            <span class="inline-flex items-center gap-1.5">
                                <i class="fas fa-user text-[10px] text-slate-400"></i>
                                {{ $company->responsable_name ?: 'Sem responsável' }}
                            </span>

                            @if ($company->email)
                                <span class="inline-flex items-center gap-1.5">
                                    <i class="fas fa-envelope text-[10px] text-slate-400"></i>
                                    {{ $company->email }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-2.5 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $isPaidPlan ? 'bg-teal-50 text-teal-700 ring-teal-100' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                <i class="fas fa-layer-group text-[10px]"></i>
                                {{ $plan?->name ?? 'Gratuito' }}
                            </span>

                            @if ($company->plan_expires_at && $company->companyPlan && !$company->companyPlan->isFree())
                                <span class="text-[11px] {{ $expired ? 'font-semibold text-red-600' : 'text-slate-500' }}">
                                    {{ $expired ? 'Expirado em' : 'Válido até' }} {{ $company->plan_expires_at->format('d/m/Y') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Métricas --}}
                    <div class="flex shrink-0 items-center justify-around gap-4 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3 xl:justify-center xl:gap-6">
                        <div class="text-center">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Views</p>
                            <p class="mt-0.5 text-sm font-bold text-slate-700">{{ number_format((int) ($company->views ?? 0), 0, ',', '.') }}</p>
                        </div>
                        <div class="h-8 w-px bg-slate-200"></div>
                        <div class="text-center">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Faturas</p>
                            <p class="mt-0.5 text-sm font-bold text-slate-700">{{ $company->invoices_count ?? 0 }}</p>
                        </div>
                        <div class="h-8 w-px bg-slate-200"></div>
                        <div class="flex flex-col items-center gap-1">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Ativa</p>
                            <x-forms.toggle
                                wire:key="status-switch-{{ $company->id }}"
                                wire:click="toggleStatus({{ $company->id }})"
                                :checked="$company->status"
                            />
                        </div>
                    </div>

                    {{-- Ações --}}
                    <div class="flex shrink-0 items-center justify-end gap-1.5">
                        <a
                            href="{{ route('web.guiaEmpresa', ['slug' => $company->slug]) }}"
                            target="_blank"
                            rel="noopener"
                            title="Visualizar no site"
                            class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-sky-200 hover:bg-sky-50 hover:text-sky-600"
                        >
                            <i class="fas fa-eye text-xs"></i>
                        </a>

                        <a
                            href="{{ route('companies.edit', ['company' => $company->id]) }}"
                            title="Editar empresa"
                            class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
                        >
                            <i class="fas fa-pen text-xs"></i>
                        </a>

                        @if (auth()->user()->isSuperAdmin())
                            <button
                                type="button"
                                wire:click="setDeleteId({{ $company->id }})"
                                title="Excluir empresa"
                                class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                            >
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400">
                    <i class="fas fa-building"></i>
                </span>
                <p class="mt-4 text-sm font-semibold text-slate-700">Nenhuma empresa encontrada</p>
                <p class="mt-1 text-xs text-slate-500">
                    @if ($search !== '' || $status !== '' || $category !== '' || $plan !== '')
                        Tente ajustar os filtros ou limpar a pesquisa.
                    @else
                        Clique em “Cadastrar Novo” para adicionar a primeira empresa.
                    @endif
                </p>
                @if ($search !== '' || $status !== '' || $category !== '' || $plan !== '')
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
        @if ($companies->hasMorePages())
            <div
                x-intersect="$wire.loadMore()"
                wire:key="load-more-page-{{ $companies->currentPage() }}"
                class="flex items-center justify-center gap-2 py-6 text-xs font-medium text-slate-400"
            >
                <i class="fas fa-circle-notch fa-spin text-teal-500"></i>
                Carregando mais empresas...
            </div>
        @elseif ($companies->total() > 0)
            <p class="py-4 text-center text-xs text-slate-400">
                Você chegou ao fim da lista — {{ $companies->total() }} {{ Str::plural('empresa', $companies->total()) }}.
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
                alt="Logomarca"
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
