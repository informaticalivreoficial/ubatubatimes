<section class="bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl px-4">

        {{-- Cabeçalho da categoria --}}
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $categoria->title }}</h1>
                @if ($categoria->content)
                    <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ strip_tags($categoria->content) }}</p>
                @endif
                <p class="mt-1 text-xs font-semibold text-slate-400">
                    {{ $empresas->total() }} {{ $empresas->total() === 1 ? 'empresa encontrada' : 'empresas encontradas' }}
                </p>
            </div>
            <a href="{{ route('web.guiaCadastrarEmpresa') }}"
               class="inline-flex w-fit items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                Cadastrar empresa grátis
            </a>
        </div>

        {{-- Filtros --}}
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                {{-- Busca --}}
                <div class="lg:col-span-2">
                    <label for="guia-search" class="mb-1 block text-xs font-bold text-slate-600">
                        Buscar empresa
                    </label>
                    <div class="relative">
                        <input
                            id="guia-search"
                            type="text"
                            wire:model.live.debounce.500ms="search"
                            placeholder="Nome, bairro, cidade ou serviço..."
                            class="w-full rounded-xl border border-slate-300 py-2.5 pl-9 pr-3 text-sm text-slate-700 placeholder-slate-400 transition focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30"
                        >
                        <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                    </div>
                    @if($search)
                        <p class="mt-1 text-xs text-slate-500">Buscando em todas as categorias do Guia.</p>
                    @endif
                </div>

                {{-- Subcategoria --}}
                <div>
                    <label for="guia-subcat" class="mb-1 block text-xs font-bold text-slate-600">
                        Subcategoria
                    </label>
                    <select
                        id="guia-subcat"
                        wire:model.live="subcategoryId"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-700 transition focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30"
                    >
                        <option value="">Todas</option>
                        @foreach($subcategories as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->title }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Bairro --}}
                <div>
                    <label for="guia-neighborhood" class="mb-1 block text-xs font-bold text-slate-600">
                        Bairro
                    </label>
                    <select
                        id="guia-neighborhood"
                        wire:model.live="neighborhood"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-700 transition focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30"
                    >
                        <option value="">Todos</option>
                        @foreach($neighborhoods as $bairro)
                            <option value="{{ $bairro }}">{{ $bairro }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Ordenação --}}
                <div>
                    <label for="guia-sort" class="mb-1 block text-xs font-bold text-slate-600">
                        Ordenar por
                    </label>
                    <select
                        id="guia-sort"
                        wire:model.live="sort"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-700 transition focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30"
                    >
                        <option value="relevance">Relevância</option>
                        <option value="name">Nome (A-Z)</option>
                        <option value="views">Mais vistos</option>
                        <option value="recent">Mais recentes</option>
                    </select>
                </div>
            </div>

            @if($search || $subcategoryId || $neighborhood)
                <div class="mt-3">
                    <button
                        type="button"
                        wire:click="clearFilters"
                        class="text-xs font-bold text-red-600 hover:underline"
                    >
                        Limpar filtros
                    </button>
                </div>
            @endif
        </div>

        {{-- Resultados --}}
        @if ($empresas->isNotEmpty())

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($empresas as $empresa)
                    <x-guia.company-card :company="$empresa" source="categoria" />
                @endforeach
            </div>

            <div class="mt-8">
                {{ $empresas->links() }}
            </div>

        @else

            <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-16 text-center">
                <i class="fa-solid fa-shop-slash text-3xl text-slate-300" aria-hidden="true"></i>
                <p class="text-sm font-semibold text-slate-600">Nenhuma empresa encontrada.</p>
                @if($search || $subcategoryId || $neighborhood)
                    <button
                        type="button"
                        wire:click="clearFilters"
                        class="text-sm font-bold text-red-600 hover:underline"
                    >
                        Limpar filtros
                    </button>
                @else
                    <a href="{{ route('web.guiaCadastrarEmpresa') }}"
                       class="text-sm font-bold text-red-600 hover:underline">
                        Seja a primeira empresa desta categoria
                    </a>
                @endif
            </div>

        @endif

    </div>
</section>
