@extends('web.master.master')

@section('content')

@php
    $plan = $invoice->companyPlan;
    $company = $invoice->company;
    $amount = 'R$ ' . number_format((float) $invoice->amount, 2, ',', '.');
    $qrSvg = null;

    if ($invoice->status === 'pending' && $invoice->pix_code) {
        try {
            $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->size(280)
                ->margin(1)
                ->errorCorrection('M')
                ->generate($invoice->pix_code);
        } catch (\Throwable $exception) {
            $qrSvg = null;
        }
    }
@endphp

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
                <a href="{{ route('web.guiaPlanos') }}" class="transition hover:text-red-600">Planos</a>
            </li>
            <li class="flex items-center gap-2">
                <i class="fa-solid fa-chevron-right text-xs text-slate-400" aria-hidden="true"></i>
                <span class="font-medium text-slate-800">Pagamento</span>
            </li>
        </ul>
    </div>
</div>

<section class="bg-slate-50 py-10 sm:py-14">
    <div class="mx-auto max-w-3xl px-4">

        @if ($invoice->isPaid())
            <div class="rounded-3xl border border-emerald-200 bg-white p-8 text-center shadow-sm">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-600">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                </span>
                <h1 class="mt-4 text-2xl font-extrabold text-slate-900">Pagamento confirmado!</h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    O plano <strong>{{ $plan?->name }}</strong> da empresa <strong>{{ $company?->alias_name }}</strong> está ativo
                    @if ($company?->plan_expires_at)
                        até <strong>{{ $company->plan_expires_at->format('d/m/Y') }}</strong>
                    @endif
                    .
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    @if ($company)
                        <a href="{{ route('web.guiaEmpresa', ['slug' => $company->slug]) }}"
                           class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800">
                            Ver minha empresa no Guia
                        </a>
                    @endif
                    <a href="{{ route('web.guiaUbatuba') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                        Voltar ao Guia
                    </a>
                </div>
            </div>
        @elseif ($invoice->status === 'pending')
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="text-center">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-600">Pagamento via PIX</p>
                    <h1 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $plan?->name }} — {{ $amount }}</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Empresa: <strong>{{ $company?->alias_name }}</strong> • Fatura #{{ $invoice->id }}
                    </p>
                </div>

                <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div class="flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        @if ($qrSvg)
                            <div class="[&>svg]:h-auto [&>svg]:w-full [&>svg]:max-w-[260px]">
                                {!! $qrSvg !!}
                            </div>
                        @else
                            <p class="text-sm text-slate-500">Não foi possível exibir o QR Code.</p>
                        @endif
                    </div>

                    <div class="flex flex-col justify-center">
                        <p class="text-sm font-bold text-slate-800">Como pagar</p>
                        <ol class="mt-2 list-decimal space-y-1.5 pl-5 text-sm text-slate-600">
                            <li>Abra o app do seu banco na área Pix.</li>
                            <li>Escaneie o QR Code ao lado ou use o copia e cola.</li>
                            <li>Confirme o pagamento de <strong>{{ $amount }}</strong>.</li>
                        </ol>

                        <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                            Expira em {{ $invoice->expires_at?->format('d/m/Y \à\s H:i') ?? '3 dias' }}
                        </p>

                        <div class="mt-4">
                            <label for="pix-code" class="mb-1 block text-xs font-bold text-slate-600">PIX copia e cola</label>
                            <textarea id="pix-code" readonly rows="3"
                                      class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-600 focus:outline-none">{{ $invoice->pix_code }}</textarea>
                            <button type="button" id="copy-pix"
                                    class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                                <i class="fa-regular fa-copy" aria-hidden="true"></i>
                                <span id="copy-pix-label">Copiar código PIX</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-center gap-2 rounded-xl bg-amber-50 px-4 py-3 text-center text-xs font-semibold text-amber-800">
                    <i class="fa-solid fa-rotate fa-spin" aria-hidden="true"></i>
                    Aguardando confirmação do pagamento. Esta página atualiza sozinha.
                </div>

                <p class="mt-4 text-center text-xs text-slate-400">
                    A ativação do plano é automática após a confirmação do PagBank. Você também receberá um e-mail de confirmação.
                </p>
            </div>
        @else
            <div class="rounded-3xl border border-amber-200 bg-white p-8 text-center shadow-sm">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-2xl text-amber-600">
                    <i class="fa-solid fa-clock" aria-hidden="true"></i>
                </span>
                <h1 class="mt-4 text-2xl font-extrabold text-slate-900">
                    {{ in_array($invoice->status, ['overdue', 'expired'], true) ? 'Este PIX expirou' : 'Pagamento não concluído' }}
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    A cobrança da fatura #{{ $invoice->id }} não foi paga dentro do prazo. Nenhum valor foi cobrado.
                    Você pode gerar uma nova cobrança PIX quando quiser.
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    @if ($plan && ! $plan->isFree())
                        <a href="{{ route('web.guiaContratarPlano', ['slug' => $plan->slug, 'empresa' => $company?->slug]) }}"
                           class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                            Gerar novo PIX
                        </a>
                    @endif
                    <a href="{{ route('web.guiaPlanos') }}" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                        Ver planos
                    </a>
                </div>
            </div>
        @endif
    </div>
</section>

@endsection

@section('js')
@if ($invoice->status === 'pending')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const copyButton = document.getElementById('copy-pix');
        const pixField = document.getElementById('pix-code');
        const copyLabel = document.getElementById('copy-pix-label');

        if (copyButton && pixField) {
            copyButton.addEventListener('click', function () {
                const finish = () => {
                    if (copyLabel) {
                        copyLabel.textContent = 'Código copiado!';
                        setTimeout(() => { copyLabel.textContent = 'Copiar código PIX'; }, 2500);
                    }
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(pixField.value).then(finish).catch(function () {
                        pixField.select();
                        document.execCommand('copy');
                        finish();
                    });
                } else {
                    pixField.select();
                    document.execCommand('copy');
                    finish();
                }
            });
        }

        const statusUrl = @json(route('web.guiaPagamentoStatus', ['token' => $invoice->public_token]));
        let checking = false;

        setInterval(function () {
            if (checking) return;
            checking = true;

            fetch(statusUrl, { headers: { 'Accept': 'application/json' } })
                .then((response) => response.json())
                .then((data) => {
                    if (data && (data.paid || data.status !== 'pending')) {
                        window.location.reload();
                    }
                })
                .catch(() => {})
                .finally(() => { checking = false; });
        }, 8000);
    });
</script>
@endif
@endsection
