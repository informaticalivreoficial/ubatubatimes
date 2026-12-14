@extends('web.master.master')

@section('content')

{{-- Breadcrumb --}}
<div class="border-b border-slate-200 bg-slate-50 py-3">
    <div class="mx-auto max-w-7xl px-4">
        <ul class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
            <li><a href="{{ route('web.home') }}" class="transition hover:text-red-600">Início</a></li>
            <li class="flex items-center gap-2">
                <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                <span class="font-medium text-slate-800">Guia de Ubatuba</span>
            </li>
        </ul>
    </div>
</div>

{{-- HERO + BUSCA --}}
<section class="relative overflow-hidden bg-slate-900">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(220,38,38,0.35),transparent_55%)]" aria-hidden="true"></div>

    <div class="relative mx-auto max-w-7xl px-4 py-12 sm:py-16">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-400">Guia de Ubatuba</p>
        <h1 class="mt-2 max-w-3xl text-3xl font-extrabold leading-tight text-white sm:text-4xl">
            Onde comer, se hospedar, passear e resolver tudo em Ubatuba
        </h1>
        <p class="mt-3 max-w-2xl text-sm text-slate-300 sm:text-base">
            O ecossistema comercial de Ubatuba: empresas locais verificadas, contato direto por WhatsApp e informações completas para quem mora ou visita a cidade.
        </p>

        <form action="{{ route('web.guiaBuscar') }}" method="GET" class="mt-6 flex max-w-2xl flex-col gap-2 sm:flex-row">
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
                <input
                    type="search"
                    name="q"
                    value=""
                    placeholder="O que você procura? Ex.: restaurante, pousada, lancha..."
                    class="w-full rounded-xl border border-white/10 bg-white py-3.5 pl-11 pr-4 text-sm text-slate-800 placeholder-slate-400 shadow-lg focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-500/40"
                    aria-label="Buscar empresas no Guia de Ubatuba"
                >
            </div>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-6 py-3.5 text-sm font-bold text-white shadow-lg transition hover:bg-red-700">
                Buscar
            </button>
        </form>

        <div class="mt-5 flex flex-wrap gap-2">
            @foreach ($pillars as $pillar)
                <a href="{{ route('web.guiaCategoria', $pillar->slug) }}"
                   class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:bg-white/15">
                    <i class="{{ $pillar->icon ?: 'fa-solid fa-store' }} text-[11px] text-red-400" aria-hidden="true"></i>
                    {{ $pillar->title }}
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- PILARES --}}
<section class="bg-slate-50 py-12">
    <div class="mx-auto max-w-7xl px-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">Explore por categoria</h2>
                <p class="mt-1 text-sm text-slate-500">Escolha o que você precisa e fale direto com as empresas de Ubatuba.</p>
            </div>
            <a href="{{ route('web.guiaBuscar') }}" class="inline-flex w-fit items-center gap-2 text-sm font-bold text-red-600 hover:text-red-700">
                Ver todas as empresas <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
            </a>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($pillars as $pillar)
                <a href="{{ route('web.guiaCategoria', $pillar->slug) }}"
                   class="group flex items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-red-200 hover:shadow-md">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-red-50 text-lg text-red-600 transition group-hover:bg-red-600 group-hover:text-white">
                        <i class="{{ $pillar->icon ?: 'fa-solid fa-store' }}" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-bold text-slate-900 group-hover:text-red-700">{{ $pillar->title }}</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            {{ \Illuminate\Support\Str::limit(strip_tags((string) $pillar->content), 90) }}
                        </p>
                        <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-bold text-red-600">
                            {{ $pillar->companies_count }} {{ $pillar->companies_count === 1 ? 'empresa' : 'empresas' }}
                            <i class="fa-solid fa-arrow-right text-[10px] transition group-hover:translate-x-0.5" aria-hidden="true"></i>
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- DESTAQUES (plano topo do hub) --}}
@if ($topHome->isNotEmpty())
    <section class="bg-white py-12">
        <div class="mx-auto max-w-7xl px-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-600">Destaques</p>
                    <h2 class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">Empresas em evidência</h2>
                </div>
                <a href="{{ route('web.guiaPlanos') }}" class="inline-flex w-fit items-center gap-2 text-sm font-bold text-slate-700 hover:text-red-700">
                    <i class="fa-solid fa-star text-xs text-amber-500" aria-hidden="true"></i>
                    Destaque sua empresa
                </a>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($topHome as $empresa)
                    <x-guia.company-card :company="$empresa" source="hub" />
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- EMPRESAS EM DESTAQUE --}}
@if ($featured->isNotEmpty())
    <section class="bg-slate-50 py-12">
        <div class="mx-auto max-w-7xl px-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Guia de Ubatuba</p>
                    <h2 class="mt-1 text-2xl font-extrabold text-slate-900 sm:text-3xl">Empresas em destaque</h2>
                    <p class="mt-1 text-sm text-slate-500">Parceiros verificados que atendem em Ubatuba.</p>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featured as $empresa)
                    <x-guia.company-card :company="$empresa" source="hub" />
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- CTA EMPRESAS --}}
<section class="bg-white py-12">
    <div class="mx-auto max-w-7xl px-4">
        <div class="overflow-hidden rounded-3xl bg-slate-900 px-6 py-10 shadow-xl sm:px-10">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-400">Sua empresa no Guia</p>
                    <h2 class="mt-2 text-2xl font-extrabold text-white sm:text-3xl">
                        Coloque sua empresa no Guia de Ubatuba
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-300">
                        Cadastro básico gratuito com fotos, descrição, localização, telefone, WhatsApp e redes sociais.
                        Quer mais visibilidade e contatos? Escolha um plano de destaque.
                    </p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('web.guiaCadastrarEmpresa') }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            Cadastrar empresa grátis
                        </a>
                        <a href="{{ route('web.guiaPlanos') }}"
                           class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">
                            Ver planos e preços
                        </a>
                    </div>
                </div>

                @if ($plans->isNotEmpty())
                    <div class="grid w-full max-w-sm gap-3">
                        @foreach ($plans->take(3) as $plan)
                            <div class="flex items-center justify-between gap-4 rounded-xl border border-white/10 bg-white/5 px-4 py-3">
                                <div>
                                    <p class="text-sm font-bold text-white">{{ $plan->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $plan->max_photos }} fotos{{ $plan->featured ? ' • destaque' : '' }}{{ $plan->top_home ? ' • topo' : '' }}</p>
                                </div>
                                <span class="whitespace-nowrap text-sm font-extrabold text-amber-300">{{ $plan->price_label }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

@if ($latest->isNotEmpty())
    <section class="bg-slate-50 py-12">
        <div class="mx-auto max-w-7xl px-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">Novas no Guia</h2>
                    <p class="mt-1 text-sm text-slate-500">Empresas que acabaram de entrar no ecossistema.</p>
                </div>
                <a href="{{ route('web.guiaCadastrarEmpresa') }}" class="inline-flex w-fit items-center gap-2 text-sm font-bold text-red-600 hover:text-red-700">
                    Cadastrar minha empresa <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($latest as $empresa)
                    <x-guia.company-card :company="$empresa" source="hub" />
                @endforeach
            </div>
        </div>
    </section>
@endif

@endsection
