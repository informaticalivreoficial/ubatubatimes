@extends('web.master.master')

@section('content')

{{-- Breadcrumb --}}
<div class="border-b border-slate-200 bg-slate-50 py-3">
    <div class="mx-auto max-w-7xl px-4">
        <ul class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
            <li><a href="{{ route('web.home') }}" class="transition hover:text-red-600">Início</a></li>
            <li class="flex items-center gap-2">
                <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                <a href="{{ route('web.guiaUbatuba') }}" class="transition hover:text-red-600">Guia</a>
            </li>

            @if ($subcategoria->parent)
                <li class="flex items-center gap-2">
                    <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                    <a href="{{ route('web.guiaCategoria', $subcategoria->parent->slug) }}" class="transition hover:text-red-600">
                        {{ $subcategoria->parent->title }}
                    </a>
                </li>
            @endif

            <li class="flex items-center gap-2">
                <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                <span class="font-medium text-slate-800">{{ $subcategoria->title }}</span>
            </li>
        </ul>
    </div>
</div>

<section class="bg-slate-50 py-8">
    <div class="mx-auto max-w-7xl px-4">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $subcategoria->title }}</h1>
                @if ($subcategoria->content)
                    <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ strip_tags($subcategoria->content) }}</p>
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

        @if ($empresas->isNotEmpty())
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($empresas as $empresa)
                    <x-guia.company-card :company="$empresa" source="subcategoria" />
                @endforeach
            </div>

            <div class="mt-8">
                {{ $empresas->links() }}
            </div>
        @else
            <div class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-16 text-center">
                <i class="fa-solid fa-shop-slash text-3xl text-slate-300" aria-hidden="true"></i>
                <p class="text-sm font-semibold text-slate-600">Nenhuma empresa encontrada nesta subcategoria.</p>
                <a href="{{ route('web.guiaCadastrarEmpresa') }}" class="text-sm font-bold text-red-600 hover:underline">
                    Seja a primeira empresa desta categoria
                </a>
            </div>
        @endif
    </div>
</section>
@endsection
