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
                <span class="font-medium text-slate-800">Cadastrar empresa</span>
            </li>
        </ul>
    </div>
</div>

<section class="bg-slate-50 py-10 sm:py-14">
    <div class="mx-auto max-w-6xl px-4">
        <div class="mx-auto mb-8 max-w-2xl text-center">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Grátis para empresas de Ubatuba</p>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900 sm:text-4xl">Cadastre sua empresa no Guia</h1>
            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                Preencha os dados abaixo e nossa equipe publica o seu perfil no Guia de Ubatuba.
                Você terá uma página própria com fotos, descrição, localização, telefone, WhatsApp e redes sociais.
            </p>
        </div>

        <livewire:web.registrar-empresa />
    </div>
</section>

@endsection
