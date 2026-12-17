<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#dc2626">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $favicon = $config?->getfaveicon();
    @endphp

    @if ($favicon)
        <link href="{{ $favicon }}" rel="shortcut icon">
    @endif

    {!! $head ?? '' !!}

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:300,400,500,600,700,800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:400,500,600,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/front.js'])

    <style>
        [x-cloak] { display: none !important; }
    </style>

    @stack('styles')
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <div class="flex min-h-screen flex-col">
        @include('web.portal.partials.nav')

        <main class="flex-1">
            @yield('content')
        </main>

        <footer class="border-t border-slate-200 bg-white py-6">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 text-center text-xs text-slate-500 sm:flex-row sm:text-left">
                <p>
                    &copy; {{ $config?->init_date ?? date('Y') }} {{ $config?->app_name ?? 'Ubatuba Times' }} · Área do anunciante
                </p>
                <div class="flex flex-wrap items-center justify-center gap-4">
                    <a href="{{ route('web.guiaPlanos') }}" class="font-semibold transition hover:text-red-600">Planos do Guia</a>
                    <a href="{{ route('web.politica') }}" class="font-semibold transition hover:text-red-600">Privacidade</a>
                    <a href="{{ route('web.home') }}" class="font-semibold transition hover:text-red-600">Voltar ao site</a>
                </div>
            </div>
        </footer>
    </div>

    @hasSection('js')
        @yield('js')
    @endif

    @stack('scripts')
</body>
</html>
