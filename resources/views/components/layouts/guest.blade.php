<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#020617">

    @php
        $authConfig = rescue(fn () => \App\Models\Config::first(), null);
        $brandName = $authConfig?->app_name ?: config('app.name', 'Ubatuba Times');
        $authLogo = null;
        if ($authConfig && ! empty($authConfig->logo_admin) && \Illuminate\Support\Facades\Storage::disk()->exists($authConfig->logo_admin)) {
            $authLogo = $authConfig->getlogoadmin();
        }
    @endphp

    <title>{{ $title ?? 'Acesso' }} | {{ $brandName }}</title>
    <link rel="icon" href="{{ asset('theme/images/chave.png') }}" type="image/png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="relative flex min-h-screen overflow-hidden">
        <aside class="relative hidden w-[46%] overflow-hidden bg-slate-950 lg:flex lg:flex-col xl:w-[50%]">
            <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ asset('theme/images/login-bg.jpg') }}');"></div>
            <div class="absolute inset-0 bg-gradient-to-br from-slate-950/95 via-slate-950/85 to-blue-950/80"></div>
            <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-cyan-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -right-16 h-96 w-96 rounded-full bg-blue-600/30 blur-3xl"></div>

            <div class="relative z-10 flex h-full flex-col justify-between p-10 xl:p-14">
                <div>
                    <a href="{{ route('web.home') }}" class="inline-flex items-center gap-3">
                        @if ($authLogo)
                            <span class="inline-flex items-center rounded-2xl bg-white/95 px-4 py-2.5 shadow-lg backdrop-blur">
                                <img src="{{ $authLogo }}" alt="{{ $brandName }}" class="h-9 w-auto max-w-[190px] object-contain">
                            </span>
                        @else
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-cyan-400 to-blue-600 text-white shadow-lg shadow-cyan-500/20">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 15c2.2-2.4 4.3-3.6 6.3-3.6 2.8 0 3.7 2.1 6.1 2.1 1.7 0 3.2-.8 4.6-2.5M3 19c2.2-2.4 4.3-3.6 6.3-3.6 2.8 0 3.7 2.1 6.1 2.1 1.7 0 3.2-.8 4.6-2.5" />
                                </svg>
                            </span>
                            <span class="text-lg font-bold tracking-tight text-white">{{ $brandName }}</span>
                        @endif
                    </a>

                    <div class="mt-16 max-w-lg">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-cyan-200 backdrop-blur">
                            <span class="h-1.5 w-1.5 rounded-full bg-cyan-300"></span>
                            Painel administrativo
                        </span>
                        <h1 class="mt-5 text-4xl font-extrabold leading-[1.1] tracking-tight text-white xl:text-5xl">
                            Gestão editorial e comercial do portal.
                        </h1>
                        <p class="mt-4 text-base leading-relaxed text-slate-300">
                            Notícias, Guia de Ubatuba, anúncios e faturas organizados em um ambiente seguro.
                        </p>
                    </div>

                    <div class="mt-10 grid max-w-lg gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-cyan-400/15 text-cyan-300">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.4-2.9 8.4-7 9.5C7.9 19.4 5 15.4 5 11V6l7-3z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12l1.7 1.7 3.3-3.4" />
                                </svg>
                            </div>
                            <p class="mt-3 text-sm font-semibold text-white">Acesso protegido</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-400">Login com verificação em duas etapas por e-mail.</p>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-400/15 text-blue-300">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5A1.5 1.5 0 015.5 4h13A1.5 1.5 0 0120 5.5v13a1.5 1.5 0 01-1.5 1.5h-13A1.5 1.5 0 014 18.5v-13z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 9h8M8 12.5h8M8 16h5" />
                                </svg>
                            </div>
                            <p class="mt-3 text-sm font-semibold text-white">Conteúdo e vendas</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-400">Notícias, empresas, planos e faturas em um só lugar.</p>
                        </div>
                    </div>
                </div>

                <p class="text-xs text-slate-400">
                    &copy; {{ $authConfig?->init_date ?? date('Y') }} {{ $brandName }}. Todos os direitos reservados.
                </p>
            </div>
        </aside>

        <main class="relative flex min-h-screen w-full flex-col items-center justify-center px-4 py-10 sm:px-6 lg:w-[54%] lg:px-10 xl:w-[50%]">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-slate-50 via-white to-slate-100"></div>
            <div class="pointer-events-none absolute right-0 top-0 h-72 w-72 rounded-full bg-cyan-100/70 blur-3xl"></div>
            <div class="pointer-events-none absolute bottom-0 left-0 h-72 w-72 rounded-full bg-blue-100/60 blur-3xl"></div>

            <div class="relative z-10 w-full max-w-md">
                <div class="mb-7 flex items-center justify-center lg:hidden">
                    <a href="{{ route('web.home') }}" class="inline-flex items-center gap-2.5">
                        @if ($authLogo)
                            <img src="{{ $authLogo }}" alt="{{ $brandName }}" class="h-10 w-auto max-w-[190px] object-contain">
                        @else
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-cyan-500 to-blue-600 text-white shadow-md shadow-blue-500/20">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 15c2.2-2.4 4.3-3.6 6.3-3.6 2.8 0 3.7 2.1 6.1 2.1 1.7 0 3.2-.8 4.6-2.5M3 19c2.2-2.4 4.3-3.6 6.3-3.6 2.8 0 3.7 2.1 6.1 2.1 1.7 0 3.2-.8 4.6-2.5" />
                                </svg>
                            </span>
                            <span class="text-lg font-extrabold tracking-tight text-slate-900">{{ $brandName }}</span>
                        @endif
                    </a>
                </div>

                {{ $slot }}

                <p class="mt-6 text-center text-xs text-slate-400">
                    {{ $brandName }} &middot; Ambiente administrativo seguro
                </p>
            </div>
        </main>
    </div>

    <livewire:components.toastr-notification />
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
</body>
</html>
