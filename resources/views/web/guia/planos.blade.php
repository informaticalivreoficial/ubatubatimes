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
                <span class="font-medium text-slate-800">Planos para empresas</span>
            </li>
        </ul>
    </div>
</div>

<section class="bg-slate-50 py-10 sm:py-14">
    <div class="mx-auto max-w-6xl px-4">
        <div class="mx-auto max-w-3xl text-center">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Para empresas de Ubatuba</p>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900 sm:text-4xl">Escolha como sua empresa aparece no Guia</h1>
            <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base">
                Comece de graça com um perfil completo e fale direto com seus clientes pelo WhatsApp.
                Quando quiser mais visibilidade, escolha um plano de destaque com cobrança recorrente e sem fidelidade.
            </p>
        </div>

        <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($plans as $plan)
                @php
                    $highlight = ! $plan->isFree() && $plan->top_home;
                @endphp
                <div class="relative flex flex-col rounded-3xl border bg-white p-6 shadow-sm {{ $highlight ? 'border-red-300 shadow-lg ring-1 ring-red-200' : 'border-slate-200' }}">
                    @if ($highlight)
                        <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-red-600 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wide text-white shadow">
                            Mais completo
                        </span>
                    @endif

                    <div class="flex items-center gap-2">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $plan->isFree() ? 'bg-slate-100 text-slate-600' : 'bg-amber-100 text-amber-600' }}">
                            <i class="fa-solid {{ $plan->isFree() ? 'fa-store' : ($plan->top_home ? 'fa-crown' : 'fa-star') }}" aria-hidden="true"></i>
                        </span>
                        <h2 class="text-lg font-extrabold text-slate-900">{{ $plan->name }}</h2>
                    </div>

                    <div class="mt-5">
                        <p class="text-3xl font-extrabold text-slate-900">{{ $plan->price_label }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $plan->isFree() ? 'Cadastro básico gratuito' : ($plan->period === 'yearly' ? 'Cobrança anual' : 'Cobrança mensal') }}
                        </p>
                    </div>

                    @if ($plan->description)
                        <p class="mt-4 text-sm leading-relaxed text-slate-600">{{ $plan->description }}</p>
                    @endif

                    <ul class="mt-5 flex-1 space-y-2.5 text-sm text-slate-700">
                        @foreach ($plan->features_list as $feature)
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-circle-check mt-0.5 text-emerald-500" aria-hidden="true"></i>
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-6">
                        @if ($plan->isFree())
                            <a href="{{ route('web.guiaCadastrarEmpresa') }}"
                               class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-800">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                Cadastrar grátis
                            </a>
                        @else
                            <a href="{{ route('web.guiaContratarPlano', ['slug' => $plan->slug]) }}"
                               class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-red-700">
                                <i class="fa-solid fa-qrcode text-base" aria-hidden="true"></i>
                                Contratar {{ $plan->name }}
                            </a>
                            <p class="mt-2 text-center text-[11px] text-slate-400">Pagamento via PIX • ativação automática</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-3">
            <div class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                <i class="fa-solid fa-bolt mt-0.5 text-amber-500" aria-hidden="true"></i>
                <div>
                    <p class="text-sm font-bold text-slate-800">Ativação rápida</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Após a confirmação do pagamento o destaque e o selo são ativados no mesmo dia.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                <i class="fa-solid fa-chart-line mt-0.5 text-emerald-500" aria-hidden="true"></i>
                <div>
                    <p class="text-sm font-bold text-slate-800">Contatos medidos</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Registramos cliques em WhatsApp, telefone, e-mail e rota para você acompanhar o retorno.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                <i class="fa-solid fa-file-invoice-dollar mt-0.5 text-sky-500" aria-hidden="true"></i>
                <div>
                    <p class="text-sm font-bold text-slate-800">Sem fidelidade</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Pagamento via PIX a cada ciclo, com cobrança automática antes de vencer. Cancele quando quiser e sua empresa volta ao plano gratuito.</p>
                </div>
            </div>
        </div>

        <div class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            <h2 class="text-lg font-extrabold text-slate-900">Ainda tem dúvidas?</h2>
            <p class="mx-auto mt-2 max-w-2xl text-sm text-slate-600">
                Fale com nossa equipe comercial pelo WhatsApp ou veja também os espaços de anúncio no portal.
            </p>
            <div class="mt-4 flex flex-wrap justify-center gap-3">
                @if ($whatsappLink)
                    <a href="{{ $whatsappLink }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                        <i class="fa-brands fa-whatsapp text-base" aria-hidden="true"></i>
                        Falar com o comercial
                    </a>
                @endif
                <a href="{{ route('web.anunciar') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                    Mídia kit do portal
                </a>
            </div>
        </div>
    </div>
</section>

@endsection
