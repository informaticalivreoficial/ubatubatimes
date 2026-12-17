@extends('web.portal.layout')

@section('content')

<section class="bg-slate-50 py-10 sm:py-16">
    <div class="mx-auto max-w-6xl px-4">
        <div class="mx-auto max-w-md rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-2xl text-red-600">
                <i class="fa-solid fa-building-user" aria-hidden="true"></i>
            </span>
            <h1 class="mt-4 text-xl font-extrabold text-slate-900">Entrar como {{ $company->alias_name }}</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Confirme para acessar a área do anunciante. Este link só pode ser usado uma vez.
            </p>

            <form method="POST" action="{{ route('web.portal.login.authenticate', ['token' => $token]) }}" class="mt-6">
                @csrf
                <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                    Entrar na área do anunciante
                </button>
            </form>

            <a href="{{ route('web.portal.login') }}" class="mt-4 inline-block text-xs font-bold text-slate-500 hover:text-red-600">
                Solicitar novo link
            </a>
        </div>
    </div>
</section>

@endsection
