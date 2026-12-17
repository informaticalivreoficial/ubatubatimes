@extends('web.master.master')

@section('content')

@include('web.portal.partials.nav')

<section class="bg-slate-50 py-8 sm:py-10">
    <div class="mx-auto max-w-6xl px-4">

        @if (session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        {{-- Resumo da empresa / plano --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Minha empresa</p>
                        @if ($company->status)
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                Publicada no Guia
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">
                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                Em análise / aguardando publicação
                            </span>
                        @endif
                    </div>

                    <h1 class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $company->alias_name }}</h1>

                    <p class="mt-1 text-sm text-slate-500">
                        {{ $company->categoriaObject?->title ?? 'Categoria não informada' }}
                        @if ($company->subcategoriaObject)
                            • {{ $company->subcategoriaObject->title }}
                        @endif
                        @if ($company->city)
                            • {{ $company->city }}{{ $company->state ? '/' . $company->state : '' }}
                        @endif
                    </p>

                    <div class="mt-4 flex flex-wrap gap-3">
                        @if ($company->status)
                            <a href="{{ route('web.guiaEmpresa', ['slug' => $company->slug]) }}"
                               class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-slate-800">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                Ver minha empresa no Guia
                            </a>
                        @endif
                        <a href="{{ route('web.portal.company') }}"
                           class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                            Editar meus dados
                        </a>
                    </div>
                </div>

                <div class="w-full shrink-0 rounded-2xl border border-slate-200 bg-slate-50 p-5 lg:w-80">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Seu plano</p>
                    <p class="mt-1 text-xl font-extrabold text-slate-900">{{ $effectivePlan?->name ?? 'Gratuito' }}</p>

                    @if ($effectivePlan && ! $effectivePlan->isFree())
                        <p class="mt-1 text-sm font-semibold text-slate-600">{{ $effectivePlan->price_label }}</p>
                        @if ($company->plan_expires_at)
                            <p class="mt-2 text-xs text-slate-500">
                                Válido até <strong class="text-slate-700">{{ $company->plan_expires_at->format('d/m/Y') }}</strong>
                            </p>
                        @endif
                    @else
                        <p class="mt-2 text-xs leading-relaxed text-slate-500">
                            Perfil básico gratuito no Guia. Faça upgrade para ganhar destaque, selo verificado e mais recursos.
                        </p>
                    @endif

                    @if ($expiredPlan)
                        <p class="mt-2 rounded-lg bg-amber-50 px-2.5 py-2 text-xs text-amber-700">
                            O plano {{ $expiredPlan->name }} venceu em {{ $company->plan_expires_at->format('d/m/Y') }}.
                        </p>
                    @endif

                    <div class="mt-4 flex flex-col gap-2">
                        @if ($effectivePlan && ! $effectivePlan->isFree())
                            <a href="{{ route('web.guiaContratarPlano', ['slug' => $effectivePlan->slug, 'empresa' => $company->slug]) }}"
                               class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-red-700">
                                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                Renovar plano
                            </a>
                        @endif
                        <a href="{{ route('web.guiaPlanos') }}"
                           class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                            Ver planos
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Indicadores --}}
        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <a href="{{ route('web.portal.invoices') }}"
               class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-red-200 hover:shadow">
                <div class="flex items-center justify-between">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
                    </span>
                    <span class="text-2xl font-extrabold text-slate-900">{{ $pendingInvoices }}</span>
                </div>
                <p class="mt-3 text-sm font-bold text-slate-800">Faturas pendentes</p>
                <p class="text-xs text-slate-500">Acompanhe e pague suas cobranças</p>
            </a>

            <a href="{{ route('web.portal.notifications') }}"
               class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-red-200 hover:shadow">
                <div class="flex items-center justify-between">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600">
                        <i class="fa-regular fa-bell" aria-hidden="true"></i>
                    </span>
                    <span class="text-2xl font-extrabold text-slate-900">{{ $unreadNotifications }}</span>
                </div>
                <p class="mt-3 text-sm font-bold text-slate-800">Notificações não lidas</p>
                <p class="text-xs text-slate-500">Avisos de plano, pagamento e cadastro</p>
            </a>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                    </span>
                    <span class="text-sm font-extrabold text-slate-900">{{ $company->isFeatured() ? 'Sim' : 'Não' }}</span>
                </div>
                <p class="mt-3 text-sm font-bold text-slate-800">Destaque no Guia</p>
                <p class="text-xs text-slate-500">{{ $company->isVerified() ? 'Selo verificado ativo' : 'Selo verificado inativo' }}</p>
            </div>
        </div>

        {{-- Últimas faturas --}}
        <div class="mt-6 rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-extrabold text-slate-900">Últimas faturas</h2>
                <a href="{{ route('web.portal.invoices') }}" class="text-xs font-bold text-red-600 hover:underline">Ver todas</a>
            </div>

            @if ($invoices->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">
                    Nenhuma fatura encontrada por enquanto.
                </p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($invoices as $invoice)
                        @php
                            $title = $invoice->companyPlan?->name
                                ?? $invoice->contract?->plan?->name
                                ?? ($invoice->ad_contract_id ? 'Fatura de anúncio #' . $invoice->ad_contract_id : 'Fatura #' . $invoice->id);
                            $isPaid = $invoice->status === 'paid';
                            $isCanceled = $invoice->status === 'canceled';
                            $isOverdue = ! $isPaid && ! $isCanceled && $invoice->isOverdue();
                        @endphp
                        <div class="flex flex-col gap-2 px-5 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div>
                                <p class="text-sm font-bold text-slate-800">{{ $title }}</p>
                                <p class="text-xs text-slate-500">
                                    Vence em {{ $invoice->due_date?->format('d/m/Y') }}
                                    • R$ {{ number_format((float) $invoice->amount, 2, ',', '.') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($isPaid)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">Pago</span>
                                @elseif ($isCanceled)
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">Cancelado</span>
                                @elseif ($isOverdue)
                                    <span class="rounded-full bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">Vencido</span>
                                @else
                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">Pendente</span>
                                @endif

                                @if (! $isPaid && ! $isCanceled && $invoice->public_token)
                                    <a href="{{ $invoice->paymentUrl() }}"
                                       class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-red-700">
                                        Pagar PIX
                                    </a>
                                @elseif ($invoice->boleto_url)
                                    <a href="{{ $invoice->boleto_url }}" target="_blank" rel="noopener"
                                       class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                        Ver boleto
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Últimas notificações --}}
        <div class="mt-6 rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-extrabold text-slate-900">Últimas notificações</h2>
                <a href="{{ route('web.portal.notifications') }}" class="text-xs font-bold text-red-600 hover:underline">Ver todas</a>
            </div>

            @if ($notifications->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">
                    Nenhuma notificação por enquanto.
                </p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($notifications as $notification)
                        <div class="flex items-start gap-3 px-5 py-3 sm:px-6 {{ $notification->read_at ? '' : 'bg-red-50/30' }}">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                                <i class="fa-regular fa-bell" aria-hidden="true"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-800">{{ $notification->data['title'] ?? 'Notificação' }}</p>
                                <p class="text-xs text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $notification->created_at?->diffForHumans() }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

@endsection
