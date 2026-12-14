@extends('web.master.master')

@section('content')

{{-- Breadcrumb --}}
<div class="border-b border-slate-200 bg-slate-50 py-3">
    <div class="mx-auto max-w-7xl px-4">
        <ul class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
            <li><a href="{{ route('web.home') }}" class="transition hover:text-red-600">Início</a></li>
            <li class="flex items-center gap-2">
                <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                <a href="{{ route('web.guiaUbatuba') }}" class="transition hover:text-red-600">Guia de Ubatuba</a>
            </li>
            <li class="flex items-center gap-2">
                <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                <span class="font-medium text-slate-800">Busca</span>
            </li>
        </ul>
    </div>
</div>

<section class="bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl px-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">
                    @if ($term !== '')
                        Resultados para “{{ $term }}”
                    @elseif ($selectedCategory)
                        {{ $selectedCategory->title }}
                    @else
                        Todas as empresas
                    @endif
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $companies->total() }} {{ $companies->total() === 1 ? 'empresa encontrada' : 'empresas encontradas' }} no Guia de Ubatuba
                </p>
            </div>
            <a href="{{ route('web.guiaCadastrarEmpresa') }}"
               class="inline-flex w-fit items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                Cadastrar empresa grátis
            </a>
        </div>

        {{-- Busca + filtros --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <form action="{{ route('web.guiaBuscar') }}" method="GET" class="flex flex-col gap-2 sm:flex-row">
                @if ($categorySlug !== '')
                    <input type="hidden" name="categoria" value="{{ $categorySlug }}">
                @endif
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ $term }}"
                           placeholder="Nome, bairro, cidade ou serviço..."
                           class="w-full rounded-xl border border-slate-300 py-2.5 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                </div>
                <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-slate-800">
                    Buscar
                </button>
            </form>

            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('web.guiaBuscar', array_filter(['q' => $term])) }}"
                   class="inline-flex items-center rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $categorySlug === '' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-red-200 hover:text-red-700' }}">
                    Todas
                </a>
                @foreach ($pillars as $pillar)
                    <a href="{{ route('web.guiaBuscar', array_filter(['q' => $term, 'categoria' => $pillar->slug])) }}"
                       class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $categorySlug === $pillar->slug ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-red-200 hover:text-red-700' }}">
                        <i class="{{ $pillar->icon ?: 'fa-solid fa-store' }} text-[10px]" aria-hidden="true"></i>
                        {{ $pillar->title }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Resultados --}}
        @if ($companies->isNotEmpty())
            <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($companies as $empresa)
                    <x-guia.company-card :company="$empresa" source="busca" />
                @endforeach
            </div>

            <div class="mt-8">
                {{ $companies->links() }}
            </div>
        @else
            <div class="mt-6 flex flex-col items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-16 text-center">
                <i class="fa-solid fa-shop-slash text-3xl text-slate-300" aria-hidden="true"></i>
                <p class="text-sm font-semibold text-slate-600">Nenhuma empresa encontrada.</p>
                <p class="text-xs text-slate-500">Tente outro termo ou explore as categorias do Guia.</p>
                <div class="mt-2 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('web.guiaBuscar') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Ver todas</a>
                    <a href="{{ route('web.guiaCadastrarEmpresa') }}" class="rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white hover:bg-red-700">Cadastrar empresa grátis</a>
                </div>
            </div>
        @endif
    </div>
</section>

@endsection
