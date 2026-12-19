@php
    $settingsActive = Route::is(['settings', 'sitemap.generator']);
    $usersActive = Route::is('users.*');
    $companiesActive = Route::is('companies.*');
    $vendasActive = Route::is('vendas.*');
    $postsActive = Route::is('posts.*');
    $favicon = !empty($config->favicon) ? $config->getfaveicon() : asset('theme/images/chave.png');
@endphp

<aside
    x-cloak
    @mouseenter="if (window.matchMedia('(min-width: 1024px)').matches) sidebarExpanded = true"
    @mouseleave="if (window.matchMedia('(min-width: 1024px)').matches) sidebarExpanded = false"
    :class="[
        mobileOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full',
        'lg:translate-x-0',
        (sidebarExpanded || mobileOpen) ? 'lg:w-64' : 'lg:w-[72px]',
    ]"
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-[width,transform] duration-200 ease-out"
>
    {{-- Marca --}}
    <div class="flex h-16 shrink-0 items-center border-b border-slate-100 px-4">
        <a
            href="{{ route('admin') }}"
            class="flex min-w-0 flex-1 items-center gap-3"
            :class="(sidebarExpanded || mobileOpen) ? '' : 'justify-center'"
        >
            <img
                x-show="!(sidebarExpanded || mobileOpen)"
                src="{{ $favicon }}"
                alt="{{ $config->app_name }}"
                class="h-9 w-9 shrink-0 object-contain"
            >
            <span
                x-show="sidebarExpanded || mobileOpen"
                x-transition.opacity.duration.150ms
                class="min-w-0 flex-1"
            >
                <img
                    src="{{ $config->getlogoadmin() }}"
                    alt="{{ $config->app_name }}"
                    class="h-9 max-w-[145px] object-contain"
                >
            </span>
        </a>

        <button
            type="button"
            @click="mobileOpen = false"
            class="ml-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 lg:hidden"
            aria-label="Fechar menu"
        >
            <i class="fas fa-times"></i>
        </button>
    </div>

    {{-- Menu --}}
    <nav class="flex-1 overflow-y-auto overflow-x-hidden px-2 py-3">
        <ul class="space-y-1">
            <li>
                <a
                    href="{{ route('admin') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ Route::is('admin') ? 'bg-teal-50 font-semibold text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    title="Painel de Controle"
                >
                    <span class="flex w-5 shrink-0 justify-center">
                        <i class="fas fa-tachometer-alt text-[15px]"></i>
                    </span>
                    <span x-show="sidebarExpanded || mobileOpen" class="truncate text-sm">Painel de Controle</span>
                </a>
            </li>

            {{-- Configurações --}}
            <li x-data="{ open: {{ $settingsActive ? 'true' : 'false' }} }">
                <button
                    type="button"
                    @click="open = !open"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition {{ $settingsActive ? 'bg-teal-50 font-semibold text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    title="Configurações"
                >
                    <span class="flex w-5 shrink-0 justify-center">
                        <i class="fas fa-cog text-[15px]"></i>
                    </span>
                    <span x-show="sidebarExpanded || mobileOpen" class="flex-1 truncate text-sm">Configurações</span>
                    <i
                        x-show="sidebarExpanded || mobileOpen"
                        class="fas fa-chevron-right text-[10px] transition-transform duration-200"
                        :class="open ? 'rotate-90' : ''"
                    ></i>
                </button>
                <ul
                    x-show="open && (sidebarExpanded || mobileOpen)"
                    x-transition.opacity.duration.150ms
                    class="ml-3 mt-1 space-y-1 border-l border-slate-200 pl-2"
                >
                    <li>
                        <a
                            href="{{ route('settings') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('settings') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Sistema</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('sitemap.generator') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('sitemap.generator') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Mapa do Site</span>
                        </a>
                    </li>
                </ul>
            </li>

            <li>
                <a
                    href="{{ route('menus.index') }}"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 transition {{ Route::is('menus.*') ? 'bg-teal-50 font-semibold text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    title="Menu"
                >
                    <span class="flex w-5 shrink-0 justify-center">
                        <i class="fas fa-list text-[15px]"></i>
                    </span>
                    <span x-show="sidebarExpanded || mobileOpen" class="truncate text-sm">Menu</span>
                </a>
            </li>

            {{-- Usuários --}}
            <li x-data="{ open: {{ $usersActive ? 'true' : 'false' }} }">
                <button
                    type="button"
                    @click="open = !open"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition {{ $usersActive ? 'bg-teal-50 font-semibold text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    title="Usuários"
                >
                    <span class="flex w-5 shrink-0 justify-center">
                        <i class="fas fa-users text-[15px]"></i>
                    </span>
                    <span x-show="sidebarExpanded || mobileOpen" class="flex-1 truncate text-sm">Usuários</span>
                    <i
                        x-show="sidebarExpanded || mobileOpen"
                        class="fas fa-chevron-right text-[10px] transition-transform duration-200"
                        :class="open ? 'rotate-90' : ''"
                    ></i>
                </button>
                <ul
                    x-show="open && (sidebarExpanded || mobileOpen)"
                    x-transition.opacity.duration.150ms
                    class="ml-3 mt-1 space-y-1 border-l border-slate-200 pl-2"
                >
                    <li>
                        <a
                            href="{{ route('users.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('users.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Clientes</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('users.time') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('users.time') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Time</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('users.create') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('users.create') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Cadastrar Novo</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- Empresas --}}
            <li x-data="{ open: {{ $companiesActive ? 'true' : 'false' }} }">
                <button
                    type="button"
                    @click="open = !open"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition {{ $companiesActive ? 'bg-teal-50 font-semibold text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    title="Empresas"
                >
                    <span class="flex w-5 shrink-0 justify-center">
                        <i class="fas fa-industry text-[15px]"></i>
                    </span>
                    <span x-show="sidebarExpanded || mobileOpen" class="flex-1 truncate text-sm">Empresas</span>
                    <i
                        x-show="sidebarExpanded || mobileOpen"
                        class="fas fa-chevron-right text-[10px] transition-transform duration-200"
                        :class="open ? 'rotate-90' : ''"
                    ></i>
                </button>
                <ul
                    x-show="open && (sidebarExpanded || mobileOpen)"
                    x-transition.opacity.duration.150ms
                    class="ml-3 mt-1 space-y-1 border-l border-slate-200 pl-2"
                >
                    <li>
                        <a
                            href="{{ route('companies.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('companies.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Listar Todos</span>
                            <span class="ml-auto rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">
                                {{ $companiesCount }}
                            </span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('companies.categories.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('companies.categories.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Categorias</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('companies.plans.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('companies.plans.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Planos do Guia</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- Vendas --}}
            <li x-data="{ open: {{ $vendasActive ? 'true' : 'false' }} }">
                <button
                    type="button"
                    @click="open = !open"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition {{ $vendasActive ? 'bg-teal-50 font-semibold text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    title="Vendas"
                >
                    <span class="flex w-5 shrink-0 justify-center">
                        <i class="fas fa-money-check text-[15px]"></i>
                    </span>
                    <span x-show="sidebarExpanded || mobileOpen" class="flex-1 truncate text-sm">Vendas</span>
                    <i
                        x-show="sidebarExpanded || mobileOpen"
                        class="fas fa-chevron-right text-[10px] transition-transform duration-200"
                        :class="open ? 'rotate-90' : ''"
                    ></i>
                </button>
                <ul
                    x-show="open && (sidebarExpanded || mobileOpen)"
                    x-transition.opacity.duration.150ms
                    class="ml-3 mt-1 space-y-1 border-l border-slate-200 pl-2"
                >
                    <li>
                        <a
                            href="{{ route('vendas.ads.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('vendas.ads.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Anúncios</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('vendas.plans.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('vendas.plans.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Formatos e Preços</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('vendas.contracts.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('vendas.contracts.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Contratos</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('vendas.invoices.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('vendas.invoices.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Faturas</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- Posts --}}
            <li x-data="{ open: {{ $postsActive ? 'true' : 'false' }} }">
                <button
                    type="button"
                    @click="open = !open"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition {{ $postsActive ? 'bg-teal-50 font-semibold text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    title="Posts"
                >
                    <span class="flex w-5 shrink-0 justify-center">
                        <i class="fas fa-pencil-alt text-[15px]"></i>
                    </span>
                    <span x-show="sidebarExpanded || mobileOpen" class="flex-1 truncate text-sm">Posts</span>
                    <i
                        x-show="sidebarExpanded || mobileOpen"
                        class="fas fa-chevron-right text-[10px] transition-transform duration-200"
                        :class="open ? 'rotate-90' : ''"
                    ></i>
                </button>
                <ul
                    x-show="open && (sidebarExpanded || mobileOpen)"
                    x-transition.opacity.duration.150ms
                    class="ml-3 mt-1 space-y-1 border-l border-slate-200 pl-2"
                >
                    <li>
                        <a
                            href="{{ route('posts.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('posts.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Listar Todos</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('posts.categories.index') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('posts.categories.index') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Categorias</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('posts.crawlers') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('posts.crawlers') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Crawlers</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('posts.lixeira') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('posts.lixeira') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Lixeira</span>
                        </a>
                    </li>
                </ul>
            </li>

            {{-- Relatórios --}}
            <li x-data="{ open: {{ Route::is('posts.reports', 'companies.reports') ? 'true' : 'false' }} }">
                <button
                    type="button"
                    @click="open = !open"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition {{ Route::is('posts.reports', 'companies.reports') ? 'bg-teal-50 font-semibold text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    title="Relatórios"
                >
                    <span class="flex w-5 shrink-0 justify-center">
                        <i class="fas fa-chart-bar text-[15px]"></i>
                    </span>
                    <span x-show="sidebarExpanded || mobileOpen" class="flex-1 truncate text-sm">Relatórios</span>
                    <i
                        x-show="sidebarExpanded || mobileOpen"
                        class="fas fa-chevron-right text-[10px] transition-transform duration-200"
                        :class="open ? 'rotate-90' : ''"
                    ></i>
                </button>
                <ul
                    x-show="open && (sidebarExpanded || mobileOpen)"
                    x-transition.opacity.duration.150ms
                    class="ml-3 mt-1 space-y-1 border-l border-slate-200 pl-2"
                >
                    <li>
                        <a
                            href="{{ route('posts.reports') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('posts.reports') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Relatório de Posts</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ route('companies.reports') }}"
                            class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition {{ Route::is('companies.reports') ? 'bg-teal-50 font-medium text-teal-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current opacity-60"></span>
                            <span class="truncate">Relatório de Empresas</span>
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </nav>
</aside>
