@php
    if (!empty(auth()->user()->avatar) && Storage::exists(auth()->user()->avatar)) {
        $cover = Storage::url(auth()->user()->avatar);
    } else {
        if (auth()->user()->gender == 'masculino') {
            $cover = asset('theme/images/avatar5.png');
        } elseif (auth()->user()->gender == 'feminino') {
            $cover = asset('theme/images/avatar3.png');
        } else {
            $cover = asset('theme/images/image.jpg');
        }
    }
@endphp

<nav class="fixed inset-x-0 top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:left-[72px]">

    {{-- LADO ESQUERDO --}}
    <div class="flex items-center gap-3">

        {{-- Abrir menu no mobile --}}
        <button
            type="button"
            @click="mobileOpen = !mobileOpen"
            class="flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 lg:hidden"
            aria-label="Abrir menu"
        >
            <i class="fas fa-bars"></i>
        </button>

        <span class="flex items-center gap-2 text-sm font-semibold text-slate-700 lg:hidden">
            <img src="{{ asset('theme/images/chave.png') }}" alt="" class="h-7 w-7 object-contain">
            <span>Administração</span>
        </span>

    </div>

    {{-- LADO DIREITO --}}
    <div class="flex items-center gap-1 sm:gap-2">

        {{-- Ver Site --}}
        <a
            href="{{ route('web.home') }}"
            target="_blank"
            title="Ver Site"
            class="flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
        >
            <i class="fas fa-desktop"></i>
        </a>

        {{-- Notificações --}}
        <livewire:components.notifications-dropdown />

        {{-- Fullscreen --}}
        <button
            type="button"
            @click="document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()"
            class="flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
            title="Tela cheia"
            aria-label="Tela cheia"
        >
            <i class="fas fa-expand-arrows-alt"></i>
        </button>

        {{-- Usuário --}}
        <div
            x-data="{ open: false }"
            class="relative ml-1 sm:ml-2"
        >

            {{-- Avatar --}}
            <button
                type="button"
                @click="open = !open"
                class="focus:outline-none"
                aria-label="Menu do usuário"
            >
                <img
                    src="{{ $cover }}"
                    alt="{{ auth()->user()->name }}"
                    class="h-10 w-10 rounded-full object-cover ring-2 ring-slate-200 transition hover:ring-teal-400"
                >
            </button>

            {{-- Dropdown --}}
            <div
                x-cloak
                x-show="open"
                @click.outside="open = false"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 z-50 mt-3 w-72 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
                style="display:none;"
            >

                {{-- Header --}}
                <div class="border-b border-slate-100 bg-slate-50 px-3 py-4">

                    <div class="flex items-center gap-3">

                        <img
                            src="{{ $cover }}"
                            alt="{{ auth()->user()->name }}"
                            class="h-12 w-12 rounded-full object-cover"
                        >

                        <div class="min-w-0">
                            <p class="truncate font-semibold text-slate-800">
                                {{ auth()->user()->name }}
                            </p>

                            <p class="truncate text-xs text-slate-500">
                                {{ auth()->user()->email }}
                            </p>
                        </div>

                    </div>

                </div>

                {{-- Menu --}}
                <div class="py-2">

                    {{-- Perfil --}}
                    <a
                        href="{{ route('users.edit', auth()->user()->id) }}"
                        class="flex items-center gap-3 px-5 py-3 text-slate-700 transition hover:bg-slate-50"
                    >
                        <i class="fas fa-user w-5 text-slate-400"></i>
                        <span>Meu Perfil</span>
                    </a>

                    {{-- Alterar senha --}}
                    <a
                        href="{{ route('profile.password') }}"
                        class="flex items-center gap-3 px-5 py-3 text-slate-700 transition hover:bg-slate-50"
                    >
                        <i class="fas fa-key w-5 text-slate-400"></i>
                        <span>Alterar senha</span>
                    </a>

                    {{-- Financeiro --}}
                    <a
                        href="#"
                        class="flex items-center gap-3 px-5 py-3 text-slate-700 transition hover:bg-slate-50"
                    >
                        <i class="fas fa-file-invoice w-5 text-slate-400"></i>
                        <span>Financeiro</span>
                    </a>

                    {{-- Suporte --}}
                    <button
                        type="button"
                        x-on:click="$dispatch('open-support-modal'); open = false"
                        class="flex w-full items-center gap-3 px-5 py-3 text-left text-slate-700 transition hover:bg-slate-50"
                    >
                        <i class="fas fa-life-ring w-5 text-red-500"></i>
                        <span>Ajuda & Suporte</span>
                    </button>

                </div>

                {{-- Footer --}}
                <div class="border-t border-slate-100 p-2">

                    @auth
                        <livewire:auth.button-logout />
                    @endauth

                </div>

            </div>

        </div>

    </div>

</nav>
