@extends('web.master.master')

@section('content')

<section class="bg-slate-50 py-10 sm:py-14">
    <div class="mx-auto max-w-5xl px-4">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <p class="text-xs font-bold uppercase tracking-wide text-red-600">Área da empresa</p>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-900">{{ $company->alias_name }}</h1>
            <p class="mt-2 text-sm text-slate-600">Você está autenticado. Em breve esta área terá o painel completo.</p>

            <form method="POST" action="{{ route('web.portal.logout') }}" class="mt-6">
                @csrf
                <button type="submit" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50">
                    Sair
                </button>
            </form>
        </div>
    </div>
</section>

@endsection
