@extends('web.master.master')

@section('content')

@include('web.portal.partials.nav')

<section class="bg-slate-50 py-8 sm:py-10">
    <div class="mx-auto max-w-6xl px-4">
        <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Área da empresa</p>
                <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Faturas e pagamentos</h1>
                <p class="mt-1 text-sm text-slate-600">Cobranças do plano do Guia e dos seus anúncios.</p>
            </div>
            <a href="{{ route('web.portal.dashboard') }}" class="text-xs font-bold text-slate-500 hover:text-red-600">
                &larr; Voltar ao início
            </a>
        </div>

        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            @if ($invoices->isEmpty())
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-2xl text-slate-400">
                        <i class="fa-solid fa-file-invoice" aria-hidden="true"></i>
                    </span>
                    <h2 class="mt-4 text-base font-extrabold text-slate-800">Nenhuma fatura encontrada</h2>
                    <p class="mt-1 text-sm text-slate-500">As faturas dos seus planos e anúncios aparecerão aqui.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 sm:px-6">Descrição</th>
                                <th class="px-5 py-3">Vencimento</th>
                                <th class="px-5 py-3">Valor</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right sm:px-6">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @foreach ($invoices as $invoice)
                                @php
                                    $isPlan = $invoice->companyPlan !== null;
                                    $title = $invoice->companyPlan?->name
                                        ?? $invoice->contract?->plan?->name
                                        ?? ($invoice->ad_contract_id ? 'Anúncio #' . $invoice->ad_contract_id : 'Fatura #' . $invoice->id);
                                    $isPaid = $invoice->status === 'paid';
                                    $isCanceled = $invoice->status === 'canceled';
                                    $isOverdue = ! $isPaid && ! $isCanceled && $invoice->isOverdue();
                                    $canRetryPlan = $isPlan
                                        && ! $isPaid
                                        && ! $isCanceled
                                        && $invoice->companyPlan
                                        && ! $invoice->companyPlan->isFree()
                                        && ! $invoice->public_token;
                                @endphp
                                <tr>
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="font-bold text-slate-800">{{ $title }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            Fatura #{{ $invoice->id }}
                                            • {{ $isPlan ? 'Plano do Guia' : 'Anúncio' }}
                                            @if ($invoice->plan_period)
                                                • {{ $invoice->plan_period === 'yearly' ? 'Anual' : 'Mensal' }}
                                            @endif
                                            @if ($invoice->is_renewal)
                                                • Renovação
                                            @endif
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                        {{ $invoice->due_date?->format('d/m/Y') ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 font-bold text-slate-800">
                                        R$ {{ number_format((float) $invoice->amount, 2, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($isPaid)
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">Pago</span>
                                            @if ($invoice->paid_at)
                                                <p class="mt-1 text-[11px] text-slate-400">{{ $invoice->paid_at->format('d/m/Y') }}</p>
                                            @endif
                                        @elseif ($isCanceled)
                                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">Cancelado</span>
                                        @elseif ($isOverdue)
                                            <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">Vencido</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">Pendente</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            @if (! $isPaid && ! $isCanceled && $invoice->public_token)
                                                <a href="{{ $invoice->paymentUrl() }}"
                                                   class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-red-700">
                                                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                                                    Pagar PIX
                                                </a>
                                            @endif

                                            @if ($invoice->boleto_url)
                                                <a href="{{ $invoice->boleto_url }}" target="_blank" rel="noopener"
                                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                                                    <i class="fa-solid fa-barcode" aria-hidden="true"></i>
                                                    Boleto
                                                </a>
                                            @endif

                                            @if ($canRetryPlan)
                                                <a href="{{ route('web.guiaContratarPlano', ['slug' => $invoice->companyPlan->slug, 'empresa' => $company->slug]) }}"
                                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                                    Gerar novo PIX
                                                </a>
                                            @endif

                                            @if ($isPaid || $isCanceled || (! $invoice->public_token && ! $invoice->boleto_url && ! $canRetryPlan))
                                                <span class="text-xs text-slate-400">—</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <p class="mt-4 text-xs leading-relaxed text-slate-500">
            A confirmação dos pagamentos via PIX é automática pelo PagBank. Em caso de dúvida sobre uma cobrança,
            fale com a redação do Ubatuba Times.
        </p>
    </div>
</section>

@endsection
