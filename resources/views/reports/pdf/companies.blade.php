<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório de Empresas - {{ $report['period_label'] ?? '' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1e293b;
            padding: 28px 32px;
        }
        .header {
            border-bottom: 2px solid #0d9488;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header h1 {
            font-size: 20px;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .header .muted { color: #64748b; font-size: 9px; }
        .header .badge {
            display: inline-block;
            background: #f0fdfa;
            color: #0f766e;
            border: 1px solid #99f6e4;
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 9px;
            font-weight: bold;
            margin-top: 6px;
        }
        .section { margin-top: 18px; }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .cards { width: 100%; border-collapse: separate; border-spacing: 6px; margin: 0 -6px; }
        .card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #f8fafc;
            padding: 10px;
            vertical-align: top;
        }
        .card .label {
            font-size: 8px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .card .value {
            font-size: 17px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }
        .card .hint { font-size: 8px; color: #64748b; margin-top: 3px; }
        .up { color: #047857; font-weight: bold; }
        .down { color: #b91c1c; font-weight: bold; }
        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data th {
            text-align: left;
            font-size: 8px;
            text-transform: uppercase;
            color: #64748b;
            border-bottom: 1px solid #cbd5e1;
            padding: 5px 6px;
        }
        table.data td {
            border-bottom: 1px solid #f1f5f9;
            padding: 5px 6px;
            vertical-align: top;
        }
        table.data td.num, table.data th.num { text-align: right; }
        .bar-track {
            width: 100%;
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            margin-top: 3px;
        }
        .bar-fill { height: 6px; background: #0d9488; border-radius: 3px; }
        .bar-fill.sky { background: #0284c7; }
        .bar-fill.violet { background: #7c3aed; }
        .bar-fill.amber { background: #d97706; }
        .badge-soft {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: bold;
            background: #f1f5f9;
            color: #475569;
        }
        .badge-green { background: #ecfdf5; color: #047857; }
        .two-col { width: 100%; border-collapse: collapse; }
        .two-col > tbody > tr > td { width: 50%; vertical-align: top; padding-right: 10px; }
        .two-col > tbody > tr > td:last-child { padding-right: 0; padding-left: 10px; }
        .footer {
            margin-top: 24px;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
            font-size: 8px;
            color: #94a3b8;
            text-align: center;
        }
        .empty { color: #94a3b8; font-style: italic; padding: 8px 0; }
        .note { color: #94a3b8; font-size: 8px; margin-top: 6px; }
    </style>
</head>
<body>
    @php
        $summary = $report['summary'] ?? [];
        $chartLabels = $report['chart']['labels'] ?? [];
        $chartData = $report['chart']['data'] ?? [];
        $points = [];
        foreach ($chartLabels as $index => $labelPoint) {
            $points[] = ['label' => $labelPoint, 'value' => $chartData[$index] ?? 0];
        }
        $chartChunks = array_chunk($points, 3);
        $leads = $report['leads'] ?? ['total' => 0, 'by_type' => []];
        $revenue = $report['revenue'] ?? ['total' => 0, 'paid_invoices' => 0];
        $rangeStart = $report['range']['start'] ?? null;
        $rangeEnd = $report['range']['end'] ?? null;

        $growthText = static function (?float $growth): string {
            if ($growth === null) {
                return 'Sem base anterior';
            }

            return ($growth >= 0 ? '+' : '-') . number_format(abs($growth), 1, ',', '.') . '%';
        };
    @endphp

    <div class="header">
        <h1>Relatório de Empresas</h1>
        <div class="muted">
            Período: {{ $report['period_label'] ?? 'Últimos 30 dias' }}
            @if ($rangeStart && $rangeEnd)
                &middot; {{ $rangeStart->format('d/m/Y') }} a {{ $rangeEnd->format('d/m/Y') }}
            @endif
        </div>
        <div class="muted">
            Filtros:
            Status {{ $report['filters']['status'] ?? 'all' }}
            &middot; Plano {{ $report['filters']['plan'] ?? 'all' }}
        </div>
        <div class="badge">Gerado em {{ $generatedAt->format('d/m/Y H:i') }}</div>
    </div>

    <table class="cards">
        <tr>
            <td class="card" style="width: 25%;">
                <div class="label">Empresas cadastradas</div>
                <div class="value">{{ number_format($summary['total'] ?? 0, 0, ',', '.') }}</div>
                <div class="hint {{ ($summary['growth']['companies'] ?? 0) >= 0 ? 'up' : 'down' }}">
                    {{ $growthText($summary['growth']['companies'] ?? null) }} vs. período anterior
                </div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="label">Ativas</div>
                <div class="value">{{ number_format($summary['active'] ?? 0, 0, ',', '.') }}</div>
                <div class="hint">{{ number_format($summary['inactive'] ?? 0, 0, ',', '.') }} inativas</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="label">Visualizações</div>
                <div class="value">{{ number_format($summary['views'] ?? 0, 0, ',', '.') }}</div>
                <div class="hint {{ ($summary['growth']['views'] ?? 0) >= 0 ? 'up' : 'down' }}">
                    {{ $growthText($summary['growth']['views'] ?? null) }} vs. período anterior
                </div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="label">Receita de planos</div>
                <div class="value">R$ {{ number_format($revenue['total'] ?? 0, 2, ',', '.') }}</div>
                <div class="hint">{{ number_format($revenue['paid_invoices'] ?? 0, 0, ',', '.') }} fatura(s) paga(s)</div>
            </td>
        </tr>
    </table>

    <div class="section">
        <div class="section-title">Resumo dos indicadores</div>
        <table class="data">
            <thead>
                <tr>
                    <th>Indicador</th>
                    <th class="num">Valor</th>
                    <th>Indicador</th>
                    <th class="num">Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Empresas verificadas</td>
                    <td class="num">{{ number_format($summary['verified'] ?? 0, 0, ',', '.') }}</td>
                    <td>Empresas em destaque</td>
                    <td class="num">{{ number_format($summary['highlighted'] ?? 0, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Empresas no Guia</td>
                    <td class="num">{{ number_format($summary['in_guide'] ?? 0, 0, ',', '.') }}</td>
                    <td>Planos pagos ativos</td>
                    <td class="num">{{ number_format($summary['paid_plan_active'] ?? 0, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Média de visualizações por empresa</td>
                    <td class="num">{{ number_format($summary['average_views'] ?? 0, 1, ',', '.') }}</td>
                    <td>Contatos gerados no período</td>
                    <td class="num">{{ number_format($leads['total'] ?? 0, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    @if (!empty($chartChunks))
        <div class="section">
            <div class="section-title">
                Evolução de cadastros
                ({{ ($report['chart']['granularity'] ?? 'day') === 'month' ? 'por mês' : 'por dia' }})
            </div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Data</th><th class="num">Empresas</th>
                        <th>Data</th><th class="num">Empresas</th>
                        <th>Data</th><th class="num">Empresas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($chartChunks as $chunk)
                        <tr>
                            @for ($i = 0; $i < 3; $i++)
                                @if (isset($chunk[$i]))
                                    <td>{{ $chunk[$i]['label'] }}</td>
                                    <td class="num">{{ number_format($chunk[$i]['value'], 0, ',', '.') }}</td>
                                @else
                                    <td></td>
                                    <td class="num"></td>
                                @endif
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="section">
        <table class="two-col">
            <tr>
                <td>
                    <div class="section-title">Distribuição por plano</div>
                    @forelse (($report['plans'] ?? []) as $planRow)
                        <div style="margin-bottom: 8px;">
                            <div style="font-weight: bold; color: #334155;">{{ $planRow['name'] }}</div>
                            <div style="color: #64748b; font-size: 8px;">
                                {{ number_format($planRow['total'], 0, ',', '.') }} empresas
                                &middot; {{ number_format($planRow['share'], 1, ',', '.') }}%
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill violet" style="width: {{ $planRow['percent'] }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty">Nenhuma empresa encontrada no período.</div>
                    @endforelse
                </td>
                <td>
                    <div class="section-title">Contatos gerados pelas empresas</div>
                    @forelse (($leads['by_type'] ?? []) as $leadType)
                        <div style="margin-bottom: 8px;">
                            <div style="font-weight: bold; color: #334155;">{{ $leadType['label'] }}</div>
                            <div style="color: #64748b; font-size: 8px;">
                                {{ number_format($leadType['total'], 0, ',', '.') }} contatos
                                &middot; {{ number_format($leadType['share'], 1, ',', '.') }}%
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill sky" style="width: {{ $leadType['share'] }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty">Nenhum contato registrado no período.</div>
                    @endforelse
                    <div class="note">Contatos de todo o portal no período, independente dos filtros de cadastro.</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <table class="two-col">
            <tr>
                <td>
                    <div class="section-title">Empresas por categoria</div>
                    @forelse (($report['categories'] ?? []) as $category)
                        <div style="margin-bottom: 8px;">
                            <div style="font-weight: bold; color: #334155;">{{ $category['name'] }}</div>
                            <div style="color: #64748b; font-size: 8px;">
                                {{ number_format($category['total'], 0, ',', '.') }} empresas
                                &middot; {{ number_format($category['views'], 0, ',', '.') }} views
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill" style="width: {{ $category['percent'] }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty">Nenhuma empresa encontrada no período.</div>
                    @endforelse
                </td>
                <td>
                    <div class="section-title">Empresas por cidade</div>
                    @forelse (($report['cities'] ?? []) as $city)
                        <div style="margin-bottom: 8px;">
                            <div style="font-weight: bold; color: #334155;">{{ $city['city'] }}</div>
                            <div style="color: #64748b; font-size: 8px;">
                                {{ number_format($city['total'], 0, ',', '.') }} empresas
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill amber" style="width: {{ $city['percent'] }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty">Nenhuma cidade informada no período.</div>
                    @endforelse
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Empresas mais visualizadas (Top 10)</div>
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 34%;">Empresa</th>
                    <th>Categoria</th>
                    <th>Plano</th>
                    <th class="num">Views</th>
                    <th>Status</th>
                    <th>Guia</th>
                    <th>Verificada</th>
                    <th>Cadastro</th>
                </tr>
            </thead>
            <tbody>
                @forelse (($report['top_companies'] ?? []) as $company)
                    <tr>
                        <td>{{ $company['name'] }}</td>
                        <td>{{ $company['category'] }}</td>
                        <td>{{ $company['plan'] }}</td>
                        <td class="num">{{ number_format($company['views'], 0, ',', '.') }}</td>
                        <td>
                            <span class="badge-soft {{ $company['status'] ? 'badge-green' : '' }}">
                                {{ $company['status'] ? 'Ativa' : 'Inativa' }}
                            </span>
                        </td>
                        <td>{{ $company['guia'] ? 'Sim' : 'Não' }}</td>
                        <td>{{ $company['verified'] ? 'Sim' : 'Não' }}</td>
                        <td>{{ $company['created_at'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty">Nenhuma empresa encontrada para os filtros selecionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="footer">
        Ubatuba Times &middot; Relatório gerado em {{ $generatedAt->format('d/m/Y \à\s H:i') }}
    </div>
</body>
</html>
