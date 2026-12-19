<?php

namespace App\Services\Reports;

use App\Models\Company;
use App\Models\CompanyLead;
use App\Models\CompanyPlan;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CompanyReportService
{
    public const PERIODS = [7, 30, 90, 180, 365];

    public const STATUSES = ['all', 'active', 'inactive'];

    /**
     * Monta todos os dados do relatório de empresas para o período/filtros informados.
     */
    public function build(int $period = 30, string $status = 'all', string $plan = 'all'): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : 30;
        $status = in_array($status, self::STATUSES, true) ? $status : 'all';
        $plan = $this->normalizePlanFilter($plan);

        $end = now()->endOfDay();
        $start = now()->subDays($period)->startOfDay();

        $previousEnd = $start->copy()->subSecond();
        $previousStart = $start->copy()->subDays($period);

        $filtered = $this->baseQuery($start, $end, $status, $plan);
        $previous = $this->baseQuery($previousStart, $previousEnd, $status, $plan);

        $total = (clone $filtered)->count();
        $active = (clone $filtered)->where('status', true)->count();
        $inactive = (clone $filtered)->where('status', false)->count();
        $verified = (clone $filtered)->where('verified', true)->count();
        $highlighted = (clone $filtered)->where('highlight', true)->count();
        $inGuide = (clone $filtered)->where('guia', true)->count();
        $totalViews = (int) (clone $filtered)->sum('views');
        $averageViews = $total > 0 ? round($totalViews / $total, 1) : 0.0;

        $paidPlanActive = (clone $filtered)
            ->whereHas('companyPlan', function (Builder $query): void {
                $query->where('period', '!=', 'free')->where('price', '>', 0);
            })
            ->where(function (Builder $query): void {
                $query->whereNull('plan_expires_at')->orWhere('plan_expires_at', '>', now());
            })
            ->count();

        $previousTotal = (clone $previous)->count();
        $previousViews = (int) (clone $previous)->sum('views');

        $planNames = CompanyPlan::query()->pluck('name', 'id');

        // Faturamento de planos (PagBank) pago dentro do período.
        $paidInvoicesQuery = Invoice::query()
            ->whereNotNull('company_plan_id')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$start, $end]);

        $planRevenue = (float) (clone $paidInvoicesQuery)->sum('amount');
        $paidInvoicesCount = (clone $paidInvoicesQuery)->count();

        // Leads/interações geradas pelas empresas no período (independente do filtro de cadastro).
        $leadRows = CompanyLead::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->orderByDesc('total')
            ->get();

        $leadLabels = [
            'whatsapp' => 'WhatsApp',
            'phone' => 'Telefone',
            'email' => 'E-mail',
            'site' => 'Site',
            'route' => 'Rota/Maps',
            'form' => 'Formulário',
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'linkedin' => 'LinkedIn',
            'twitter' => 'X/Twitter',
        ];

        $leadsTotal = (int) $leadRows->sum('total');

        return [
            'filters' => [
                'period' => $period,
                'status' => $status,
                'plan' => $plan,
            ],
            'period_label' => "Últimos {$period} dias",
            'range' => [
                'start' => $start,
                'end' => $end,
            ],
            'summary' => [
                'total' => $total,
                'active' => $active,
                'inactive' => $inactive,
                'verified' => $verified,
                'highlighted' => $highlighted,
                'in_guide' => $inGuide,
                'views' => $totalViews,
                'average_views' => $averageViews,
                'paid_plan_active' => $paidPlanActive,
                'growth' => [
                    'companies' => $this->growth($total, $previousTotal),
                    'views' => $this->growth($totalViews, $previousViews),
                ],
            ],
            'chart' => $this->chartData($filtered, $start, $end, $period),
            'plans' => $this->planDistribution($filtered, $total, $planNames->all()),
            'categories' => $this->categories($filtered),
            'cities' => $this->cities($filtered),
            'top_companies' => $this->topCompanies($filtered, $planNames->all()),
            'leads' => [
                'total' => $leadsTotal,
                'by_type' => $leadRows->take(6)->map(function ($row) use ($leadLabels, $leadsTotal): array {
                    $count = (int) $row->total;
                    $type = (string) $row->type;

                    return [
                        'type' => $type,
                        'label' => $leadLabels[$type] ?? ucfirst($type),
                        'total' => $count,
                        'share' => $leadsTotal > 0 ? round(($count / $leadsTotal) * 100, 1) : 0.0,
                    ];
                })->all(),
            ],
            'revenue' => [
                'total' => round($planRevenue, 2),
                'paid_invoices' => $paidInvoicesCount,
            ],
        ];
    }

    private function baseQuery(Carbon $start, Carbon $end, string $status, string $plan): Builder
    {
        return Company::query()
            ->whereBetween('companies.created_at', [$start, $end])
            ->when($status === 'active', fn (Builder $query) => $query->where('companies.status', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('companies.status', false))
            ->when($plan === 'none', fn (Builder $query) => $query->whereNull('companies.company_plan_id'))
            ->when($plan !== 'all' && $plan !== 'none', fn (Builder $query) => $query->where('companies.company_plan_id', (int) $plan));
    }

    private function normalizePlanFilter(string $plan): string
    {
        $plan = trim($plan);

        if ($plan === '' || $plan === 'all') {
            return 'all';
        }

        if ($plan === 'none') {
            return 'none';
        }

        return ctype_digit($plan) ? $plan : 'all';
    }

    /**
     * @return array{labels: array<int, string>, data: array<int, int>, granularity: string}
     */
    private function chartData(Builder $query, Carbon $start, Carbon $end, int $period): array
    {
        if ($period > 90) {
            $monthExpression = $this->monthExpression();

            $rows = (clone $query)
                ->selectRaw("{$monthExpression} as bucket, COUNT(*) as total")
                ->groupByRaw($monthExpression)
                ->pluck('total', 'bucket');

            $labels = [];
            $data = [];
            $cursor = $start->copy()->startOfMonth();
            $last = $end->copy()->startOfMonth();

            while ($cursor->lte($last)) {
                $labels[] = $cursor->format('m/Y');
                $data[] = (int) ($rows[$cursor->format('Y-m')] ?? 0);
                $cursor->addMonth();
            }

            return ['labels' => $labels, 'data' => $data, 'granularity' => 'month'];
        }

        $rows = (clone $query)
            ->selectRaw('DATE(created_at) as bucket, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'bucket');

        $labels = [];
        $data = [];
        $cursor = $start->copy()->startOfDay();
        $last = $end->copy()->startOfDay();

        while ($cursor->lte($last)) {
            $labels[] = $cursor->format('d/m');
            $data[] = (int) ($rows[$cursor->format('Y-m-d')] ?? 0);
            $cursor->addDay();
        }

        return ['labels' => $labels, 'data' => $data, 'granularity' => 'day'];
    }

    private function monthExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";
    }

    /**
     * @param  array<int, string>  $planNames
     */
    private function planDistribution(Builder $query, int $total, array $planNames): array
    {
        $rows = (clone $query)
            ->selectRaw('company_plan_id, COUNT(*) as total')
            ->groupBy('company_plan_id')
            ->orderByDesc('total')
            ->get();

        $max = (int) ($rows->max('total') ?? 0);

        return $rows->map(function ($row) use ($planNames, $total, $max): array {
            $id = $row->company_plan_id !== null ? (int) $row->company_plan_id : null;
            $count = (int) $row->total;

            return [
                'id' => $id,
                'name' => $id !== null ? ($planNames[$id] ?? 'Plano removido') : 'Sem plano',
                'total' => $count,
                'percent' => $max > 0 ? (int) round(($count / $max) * 100) : 0,
                'share' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        })->all();
    }

    private function categories(Builder $query): array
    {
        $rows = (clone $query)
            ->join('cat_companies', 'cat_companies.id', '=', 'companies.category_id')
            ->selectRaw('companies.category_id as category_id, cat_companies.title as name, COUNT(*) as total, COALESCE(SUM(companies.views), 0) as views')
            ->groupBy('companies.category_id', 'cat_companies.title')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $max = (int) ($rows->max('total') ?? 0);

        return $rows->map(function ($row) use ($max): array {
            $count = (int) $row->total;

            return [
                'id' => (int) $row->category_id,
                'name' => (string) $row->name,
                'total' => $count,
                'views' => (int) $row->views,
                'percent' => $max > 0 ? (int) round(($count / $max) * 100) : 0,
            ];
        })->all();
    }

    private function cities(Builder $query): array
    {
        $rows = (clone $query)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->selectRaw('city, COUNT(*) as total')
            ->groupBy('city')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $max = (int) ($rows->max('total') ?? 0);

        return $rows->map(function ($row) use ($max): array {
            $count = (int) $row->total;

            return [
                'city' => (string) $row->city,
                'total' => $count,
                'percent' => $max > 0 ? (int) round(($count / $max) * 100) : 0,
            ];
        })->all();
    }

    /**
     * @param  array<int, string>  $planNames
     */
    private function topCompanies(Builder $query, array $planNames): array
    {
        return (clone $query)
            ->with(['categoriaObject'])
            ->orderByDesc('views')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function (Company $company) use ($planNames): array {
                $planId = $company->company_plan_id !== null ? (int) $company->company_plan_id : null;

                return [
                    'id' => $company->id,
                    'name' => (string) ($company->alias_name ?: $company->social_name),
                    'category' => $company->categoriaObject?->title ?? '—',
                    'plan' => $planId !== null ? ($planNames[$planId] ?? 'Plano removido') : 'Sem plano',
                    'views' => (int) $company->views,
                    'status' => (bool) $company->status,
                    'guia' => (bool) $company->guia,
                    'verified' => (bool) $company->verified,
                    'created_at' => $company->created_at?->format('d/m/Y'),
                ];
            })
            ->all();
    }

    private function growth(float|int $current, float|int $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
