<?php

namespace App\Services\Reports;

use App\Enums\PostType;
use App\Models\Post;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PostReportService
{
    public const PERIODS = [7, 30, 90, 180, 365];

    public const TYPES = ['all', 'noticia', 'artigo', 'pagina'];

    public const STATUSES = ['all', 'published', 'draft'];

    /**
     * Monta todos os dados do relatório de posts para o período/filtros informados.
     */
    public function build(int $period = 30, string $type = 'all', string $status = 'all'): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : 30;
        $type = in_array($type, self::TYPES, true) ? $type : 'all';
        $status = in_array($status, self::STATUSES, true) ? $status : 'all';

        $end = now()->endOfDay();
        $start = now()->subDays($period)->startOfDay();

        $previousEnd = $start->copy()->subSecond();
        $previousStart = $start->copy()->subDays($period);

        // Base sem o filtro de tipo, usada apenas para a distribuição por tipo.
        $scoped = $this->baseQuery($start, $end, 'all', $status);

        $filtered = $this->baseQuery($start, $end, $type, $status);
        $previous = $this->baseQuery($previousStart, $previousEnd, $type, $status);

        $totalPosts = (clone $filtered)->count();
        $totalPublished = (clone $filtered)->where('status', true)->count();
        $totalDrafts = (clone $filtered)->where('status', false)->count();
        $totalViews = (int) (clone $filtered)->sum('views');
        $totalHighlight = (clone $filtered)->where('highlight', true)->count();
        $averageViews = $totalPosts > 0 ? round($totalViews / $totalPosts, 1) : 0.0;

        $typeCounts = [
            'noticia' => (clone $scoped)->where('type', 'noticia')->count(),
            'artigo' => (clone $scoped)->where('type', 'artigo')->count(),
            'pagina' => (clone $scoped)->where('type', 'pagina')->count(),
        ];

        $previousPosts = (clone $previous)->count();
        $previousViews = (int) (clone $previous)->sum('views');

        return [
            'filters' => [
                'period' => $period,
                'type' => $type,
                'status' => $status,
            ],
            'period_label' => "Últimos {$period} dias",
            'range' => [
                'start' => $start,
                'end' => $end,
            ],
            'summary' => [
                'total_posts' => $totalPosts,
                'published' => $totalPublished,
                'drafts' => $totalDrafts,
                'views' => $totalViews,
                'average_views' => $averageViews,
                'highlighted' => $totalHighlight,
                'growth' => [
                    'posts' => $this->growth($totalPosts, $previousPosts),
                    'views' => $this->growth($totalViews, $previousViews),
                ],
            ],
            'types' => $typeCounts,
            'chart' => $this->chartData($filtered, $start, $end, $period),
            'categories' => $this->categories($filtered),
            'authors' => $this->authors($filtered),
            'top_posts' => $this->topPosts($filtered),
        ];
    }

    private function baseQuery(Carbon $start, Carbon $end, string $type, string $status): Builder
    {
        return Post::query()
            ->whereBetween('posts.created_at', [$start, $end])
            ->when($type !== 'all', fn (Builder $query) => $query->where('posts.type', $type))
            ->when($status === 'published', fn (Builder $query) => $query->where('posts.status', true))
            ->when($status === 'draft', fn (Builder $query) => $query->where('posts.status', false));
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

    private function categories(Builder $query): array
    {
        $rows = (clone $query)
            ->join('cat_post', 'cat_post.id', '=', 'posts.category')
            ->selectRaw('posts.category as category_id, cat_post.title as name, COUNT(*) as posts_count, COALESCE(SUM(posts.views), 0) as views')
            ->groupBy('posts.category', 'cat_post.title')
            ->orderByDesc('posts_count')
            ->limit(8)
            ->get();

        $max = (int) ($rows->max('posts_count') ?? 0);

        return $rows->map(function ($row) use ($max): array {
            $count = (int) $row->posts_count;

            return [
                'id' => (int) $row->category_id,
                'name' => (string) $row->name,
                'posts' => $count,
                'views' => (int) $row->views,
                'percent' => $max > 0 ? (int) round(($count / $max) * 100) : 0,
            ];
        })->all();
    }

    private function authors(Builder $query): array
    {
        $rows = (clone $query)
            ->join('users', 'users.id', '=', 'posts.autor')
            ->selectRaw('posts.autor as user_id, users.name as name, COUNT(*) as posts_count, COALESCE(SUM(posts.views), 0) as views')
            ->groupBy('posts.autor', 'users.name')
            ->orderByDesc('posts_count')
            ->limit(8)
            ->get();

        $max = (int) ($rows->max('posts_count') ?? 0);

        return $rows->map(function ($row) use ($max): array {
            $count = (int) $row->posts_count;

            return [
                'id' => (int) $row->user_id,
                'name' => (string) $row->name,
                'posts' => $count,
                'views' => (int) $row->views,
                'percent' => $max > 0 ? (int) round(($count / $max) * 100) : 0,
            ];
        })->all();
    }

    private function topPosts(Builder $query): array
    {
        $typeLabels = PostType::labels();

        return (clone $query)
            ->with(['categoryObject', 'userObject'])
            ->orderByDesc('views')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn (Post $post): array => [
                'id' => $post->id,
                'title' => (string) $post->title,
                'type' => (string) $post->type,
                'type_label' => $typeLabels[$post->type] ?? (string) $post->type,
                'category' => $post->categoryObject?->title ?? '—',
                'author' => $post->userObject?->name ?? '—',
                'views' => (int) $post->views,
                'status' => (bool) $post->status,
                'created_at' => $post->created_at?->format('d/m/Y'),
            ])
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
