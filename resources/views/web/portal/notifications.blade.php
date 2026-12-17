@extends('web.master.master')

@section('content')

@include('web.portal.partials.nav')

<section class="bg-slate-50 py-8 sm:py-10">
    <div class="mx-auto max-w-4xl px-4">
        <div class="mb-5">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Área da empresa</p>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Notificações</h1>
            <p class="mt-1 text-sm text-slate-600">Avisos sobre plano, pagamentos e cadastro da sua empresa.</p>
        </div>

        <livewire:portal.notifications />
    </div>
</section>

@endsection
