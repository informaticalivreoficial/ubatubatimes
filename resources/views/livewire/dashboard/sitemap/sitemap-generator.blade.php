<div class="space-y-6">
    @section('title', 'Sitemap')

    {{-- Cabeçalho --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin') }}" class="transition hover:text-teal-600">Painel de Controle</a>
                <i class="fas fa-chevron-right text-[9px]"></i>
                <span class="text-slate-600">Sitemap</span>
            </nav>

            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-lg text-teal-600">
                    <i class="fas fa-sitemap"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Sitemap</h1>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Gerencie o arquivo <code class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-600">sitemap.xml</code> enviado aos mecanismos de busca.
                    </p>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 flex-col gap-2 sm:flex-row sm:items-center">
            <button
                type="button"
                wire:click="generate"
                wire:loading.attr="disabled"
                wire:target="generate"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70"
            >
                <span wire:loading.remove wire:target="generate" class="inline-flex items-center gap-2">
                    <i class="fas fa-sync-alt text-xs"></i>
                    Gerar Sitemap Agora
                </span>
                <span wire:loading wire:target="generate" class="inline-flex items-center gap-2">
                    <i class="fas fa-spinner fa-spin text-xs"></i>
                    Gerando...
                </span>
            </button>

            @if ($lastGenerated)
                <a
                    href="{{ asset('sitemap.xml') }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
                >
                    <i class="fas fa-eye text-xs"></i>
                    Visualizar Sitemap
                </a>
            @endif
        </div>
    </div>

    {{-- Indicadores --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-lg text-sky-600">
                <i class="fas fa-link"></i>
            </span>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Total de URLs</p>
                <p class="mt-0.5 text-2xl font-bold tracking-tight text-slate-800">
                    {{ number_format($totalUrls, 0, ',', '.') }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-lg text-emerald-600">
                <i class="fas fa-clock"></i>
            </span>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Última geração</p>
                <p class="mt-0.5 text-lg font-bold tracking-tight text-slate-800">
                    {{ $lastGenerated ?? 'Nunca gerado' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Informações --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-600">
                <i class="fas fa-info-circle text-xs"></i>
            </span>
            <h2 class="text-sm font-semibold text-slate-800">Informações</h2>
        </div>

        <ul class="space-y-3 text-xs text-slate-600">
            <li class="flex items-start gap-2">
                <i class="fas fa-arrow-right mt-0.5 text-[10px] text-teal-500"></i>
                <span>
                    O sitemap é salvo em:
                    <code class="break-all rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-700">{{ public_path('sitemap.xml') }}</code>
                </span>
            </li>
            <li class="flex items-start gap-2">
                <i class="fas fa-arrow-right mt-0.5 text-[10px] text-teal-500"></i>
                <span>
                    Adicione no Google Search Console:
                    <a
                        href="{{ url('sitemap.xml') }}"
                        target="_blank"
                        rel="noopener"
                        class="font-semibold text-teal-700 underline decoration-teal-200 underline-offset-2 transition hover:text-teal-800"
                    >{{ url('sitemap.xml') }}</a>
                </span>
            </li>
            <li class="flex items-start gap-2">
                <i class="fas fa-arrow-right mt-0.5 text-[10px] text-teal-500"></i>
                <span>O agendador gera o sitemap automaticamente todos os dias; use o botão acima para gerar sob demanda.</span>
            </li>
        </ul>
    </div>
</div>
