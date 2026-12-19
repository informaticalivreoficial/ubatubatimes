<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório de Posts - {{ $report['period_label'] ?? '' }}</title>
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
        .bar-fill.indigo { background: #6366f1; }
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
        .badge-amber { background: #fffbeb; color: #b45309; }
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
    </style>
</head>
<body>
    @php
        $summary = $report['summary'] ?? [];
        $types = $report['types'] ?? ['noticia' => 0, 'artigo' => 0, 'pagina' => 0];
        $chartLabels = $report['chart']['labels'] ?? [];
        $chartData = $report['chart']['data'] ?? [];
        $points = [];
        foreach ($chartLabels as $index => $labelPoint) {
            $points[] = ['label' => $labelPoint, 'value' => $chartData[$index] ?? 0];
        }
        $chartChunks = array_chunk($points, 3);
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
        <h1>Relatório de Posts</h1>
        <div class="muted">
            Período: {{ $report['period_label'] ?? 'Últimos 30 dias' }}
            @if ($rangeStart && $rangeEnd)
                &middot; {{ $rangeStart->format('d/m/Y') }} a {{ $rangeEnd->format('d/m/Y') }}
            @endif
        </div>
        <div class="muted">
            Filtros:
            Tipo {{ $report['filters']['type'] ?? 'all' }}
            &middot; Status {{ $report['filters']['status'] ?? 'all' }}
        </div>
        <div class="badge">Gerado em {{ $generatedAt->format('d/m/Y H:i') }}</div>
    </div>

    <table class="cards">
        <tr>
            <td class="card" style="width: 25%;">
                <div class="label">Total de posts</div>
                <div class="value">{{ number_format($summary['total_posts'] ?? 0, 0, ',', '.') }}</div>
                <div class="hint {{ ($summary['growth']['posts'] ?? 0) >= 0 ? 'up' : 'down' }}">
                    {{ $growthText($summary['growth']['posts'] ?? null) }} vs. período anterior
                </div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="label">Publicados</div>
                <div class="value">{{ number_format($summary['published'] ?? 0, 0, ',', '.') }}</div>
                <div class="hint">Posts com status publicado</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="label">Rascunhos</div>
                <div class="value">{{ number_format($summary['drafts'] ?? 0, 0, ',', '.') }}</div>
                <div class="hint">Aguardando publicação</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="label">Visualizações</div>
                <div class="value">{{ number_format($summary['views'] ?? 0, 0, ',', '.') }}</div>
                <div class="hint {{ ($summary['growth']['views'] ?? 0) >= 0 ? 'up' : 'down' }}">
                    {{ $growthText($summary['growth']['views'] ?? null) }} vs. período anterior
                </div>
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
                    <td>Média de visualizações por post</td>
                    <td class="num">{{ number_format($summary['average_views'] ?? 0, 1, ',', '.') }}</td>
                    <td>Posts em destaque</td>
                    <td class="num">{{ number_format($summary['highlighted'] ?? 0, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Notícias</td>
                    <td class="num">{{ number_format($types['noticia'] ?? 0, 0, ',', '.') }}</td>
                    <td>Artigos</td>
                    <td class="num">{{ number_format($types['artigo'] ?? 0, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Páginas</td>
                    <td class="num">{{ number_format($types['pagina'] ?? 0, 0, ',', '.') }}</td>
                    <td>Total de conteúdo</td>
                    <td class="num">{{ number_format(($types['noticia'] ?? 0) + ($types['artigo'] ?? 0) + ($types['pagina'] ?? 0), 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    @if (!empty($chartChunks))
        <div class="section">
            <div class="section-title">
                Evolução de publicações
                ({{ ($report['chart']['granularity'] ?? 'day') === 'month' ? 'por mês' : 'por dia' }})
            </div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Data</th><th class="num">Posts</th>
                        <th>Data</th><th class="num">Posts</th>
                        <th>Data</th><th class="num">Posts</th>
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
                    <div class="section-title">Posts por categoria</div>
                    @forelse (($report['categories'] ?? []) as $category)
                        <div style="margin-bottom: 8px;">
                            <div style="font-weight: bold; color: #334155;">{{ $category['name'] }}</div>
                            <div style="color: #64748b; font-size: 8px;">
                                {{ number_format($category['posts'], 0, ',', '.') }} posts
                                &middot; {{ number_format($category['views'], 0, ',', '.') }} views
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill" style="width: {{ $category['percent'] }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty">Nenhum post encontrado no período.</div>
                    @endforelse
                </td>
                <td>
                    <div class="section-title">Posts por autor</div>
                    @forelse (($report['authors'] ?? []) as $author)
                        <div style="margin-bottom: 8px;">
                            <div style="font-weight: bold; color: #334155;">{{ $author['name'] }}</div>
                            <div style="color: #64748b; font-size: 8px;">
                                {{ number_format($author['posts'], 0, ',', '.') }} posts
                                &middot; {{ number_format($author['views'], 0, ',', '.') }} views
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill indigo" style="width: {{ $author['percent'] }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty">Nenhum post encontrado no período.</div>
                    @endforelse
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Posts mais visualizados (Top 10)</div>
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 38%;">Título</th>
                    <th>Tipo</th>
                    <th>Categoria</th>
                    <th>Autor</th>
                    <th class="num">Views</th>
                    <th>Status</th>
                    <th>Data</th>
                </tr>
            </thead>
            <tbody>
                @forelse (($report['top_posts'] ?? []) as $post)
                    <tr>
                        <td>{{ $post['title'] }}</td>
                        <td>{{ $post['type_label'] }}</td>
                        <td>{{ $post['category'] }}</td>
                        <td>{{ $post['author'] }}</td>
                        <td class="num">{{ number_format($post['views'], 0, ',', '.') }}</td>
                        <td>
                            <span class="badge-soft {{ $post['status'] ? 'badge-green' : 'badge-amber' }}">
                                {{ $post['status'] ? 'Publicado' : 'Rascunho' }}
                            </span>
                        </td>
                        <td>{{ $post['created_at'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">Nenhum post encontrado para os filtros selecionados.</td>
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
