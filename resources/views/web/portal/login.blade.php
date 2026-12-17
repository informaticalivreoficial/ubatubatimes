@extends('web.portal.layout')

@section('content')

<section class="bg-slate-50 py-10 sm:py-16">
    <div class="mx-auto max-w-6xl px-4">
        <div class="mx-auto mb-8 max-w-2xl text-center">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Guia de Ubatuba</p>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900 sm:text-4xl">Área do anunciante</h1>
            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                Acompanhe o plano, as faturas e as informações do seu perfil no Guia de Ubatuba.
            </p>
        </div>

        @if (session('portal_error'))
            <div class="mx-auto mb-5 max-w-md rounded-xl border border-red-200 bg-red-50 p-3 text-center text-sm text-red-700">
                <i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>
                {{ session('portal_error') }}
            </div>
        @endif

        @if (session('status'))
            <div class="mx-auto mb-5 max-w-md rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-center text-sm text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        <livewire:portal.login />
    </div>
</section>

@endsection
