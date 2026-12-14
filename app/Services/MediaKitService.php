<?php

namespace App\Services;

use App\Models\Config;
use App\Models\Plan;
use App\Models\Post;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Spatie\Analytics\OrderBy;
use Spatie\Analytics\Period;
use Throwable;

/**
 * Reúne os números exibidos na página pública "Anuncie" (mídia kit).
 *
 * Fontes:
 * - Google Analytics 4 para audiência, páginas e geografia;
 * - Meta Graph API para seguidores/alcance das redes;
 * - banco local para matérias de destaque e formatos/preços.
 *
 * Nenhuma consulta externa pode derrubar a página: cada bloco tem try/catch e
 * devolve um valor vazio quando a fonte está indisponível.
 */
class MediaKitService
{
    private const CACHE_MINUTES = 60;

    public function __construct(private MetaInsightsService $meta)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Config $config): array
    {
        $social = $this->meta->summary();

        return [
            'site' => $this->siteSummary(),
            'monthly' => $this->monthlyTraffic(),
            'geography' => $this->geography(),
            'devices' => $this->devices(),
            'topArticles' => $this->topArticles(),
            'social' => $social,
            'networks' => $this->networks($config, $social),
            'offers' => $this->offers(),
            'contentCount' => $this->contentCount(),
            'generatedAt' => now(),
        ];
    }

    /**
     * Totais dos últimos 30 dias e comparação com o período anterior.
     *
     * @return array<string, mixed>
     */
    public function siteSummary(): array
    {
        $empty = [
            'available' => false,
            'users' => 0,
            'newUsers' => 0,
            'pageViews' => 0,
            'sessions' => 0,
            'avgDuration' => 0,
            'engagementRate' => 0.0,
            'pagesPerSession' => 0.0,
            'growth' => ['users' => null, 'pageViews' => null],
        ];

        try {
            $current = $this->remember('site_30d', fn (): array => $this->totals(Period::days(30)));

            $previous = $this->remember(
                'site_previous_30d',
                fn (): array => $this->totals(Period::create(now()->subDays(60), now()->subDays(30)))
            );

            return [
                'available' => true,
                'users' => $current['users'],
                'newUsers' => $current['newUsers'],
                'pageViews' => $current['pageViews'],
                'sessions' => $current['sessions'],
                'avgDuration' => (int) round($current['avgDuration']),
                'engagementRate' => round($current['engagementRate'] * 100, 1),
                'pagesPerSession' => $current['sessions'] > 0
                    ? round($current['pageViews'] / $current['sessions'], 2)
                    : 0.0,
                'growth' => [
                    'users' => $this->growth($current['users'], $previous['users']),
                    'pageViews' => $this->growth($current['pageViews'], $previous['pageViews']),
                ],
            ];
        } catch (Throwable $exception) {
            $this->warn('totais de 30 dias', $exception);

            return $empty;
        }
    }

    /**
     * Série contínua dos 12 meses fechados (o mês atual, ainda parcial, fica
     * de fora para o gráfico não terminar em queda artificial).
     *
     * @return array{labels: array<int, string>, users: array<int, int|null>, pageViews: array<int, int|null>, totalUsers: int, totalPageViews: int, averageUsers: int}
     */
    public function monthlyTraffic(): array
    {
        $end = now()->startOfMonth()->subMonth();
        $start = $end->copy()->subMonths(11);

        $empty = [
            'labels' => [],
            'users' => [],
            'pageViews' => [],
            'totalUsers' => 0,
            'totalPageViews' => 0,
            'averageUsers' => 0,
        ];

        try {
            $rows = $this->remember('monthly_12m', fn (): Collection => \Analytics::get(
                Period::months(12),
                metrics: ['totalUsers', 'screenPageViews'],
                dimensions: ['yearMonth'],
            ))->keyBy(fn ($row) => (string) ($row['yearMonth'] ?? ''));

            $labels = [];
            $users = [];
            $pageViews = [];

            for ($i = 0; $i < 12; $i++) {
                $date = $start->copy()->addMonths($i);
                $row = $rows->get($date->format('Ym'), []);

                $labels[] = ucfirst($date->translatedFormat('M/y'));
                $users[] = array_key_exists('totalUsers', $row) ? (int) $row['totalUsers'] : null;
                $pageViews[] = array_key_exists('screenPageViews', $row) ? (int) $row['screenPageViews'] : null;
            }

            $monthsWithData = collect($users)->filter(fn ($value) => (int) $value > 0)->count();
            $totalUsers = array_sum($users);

            return [
                'labels' => $labels,
                'users' => $users,
                'pageViews' => $pageViews,
                'totalUsers' => $totalUsers,
                'totalPageViews' => array_sum($pageViews),
                'averageUsers' => $monthsWithData > 0 ? (int) round($totalUsers / $monthsWithData) : 0,
            ];
        } catch (Throwable $exception) {
            $this->warn('série mensal', $exception);

            return $empty;
        }
    }

    /**
     * Cidades dos últimos 30 dias com participação no total.
     *
     * @return array<int, array{city: string, sessions: int, share: float}>
     */
    public function geography(): array
    {
        try {
            $rows = $this->remember('cities_30d', fn (): Collection => \Analytics::get(
                Period::days(30),
                metrics: ['sessions'],
                dimensions: ['city', 'country'],
                maxResults: 100,
                orderBy: [OrderBy::metric('sessions', true)],
            ));

            $rows = collect($rows)
                ->map(fn ($row): array => [
                    'city' => trim((string) ($row['city'] ?? '')),
                    'country' => trim((string) ($row['country'] ?? '')),
                    'sessions' => (int) ($row['sessions'] ?? 0),
                ])
                ->filter(fn (array $row): bool => $row['sessions'] > 0);

            // A página é comercial e local: mostramos cidades brasileiras.
            // O tráfego de robôs/data centers (Singapura, Dublin, etc.) fica fora.
            $brazilian = $rows
                ->filter(fn (array $row): bool => in_array(strtolower($row['country']), ['brazil', 'brasil'], true)
                    && $row['city'] !== ''
                    && $row['city'] !== '(not set)')
                ->groupBy('city')
                ->map(fn (Collection $group, string $city): array => [
                    'city' => $city,
                    'sessions' => (int) $group->sum('sessions'),
                ])
                ->sortByDesc('sessions')
                ->values();

            $rows = $brazilian->isNotEmpty()
                ? $brazilian
                : $rows->filter(fn (array $row): bool => $row['city'] !== '')->values();

            $total = (int) $rows->sum('sessions');

            if ($total === 0) {
                return [];
            }

            return $rows
                ->take(8)
                ->map(fn (array $row): array => [
                    'city' => ($row['city'] === '' || $row['city'] === '(not set)')
                        ? 'Não informado'
                        : $row['city'],
                    'sessions' => $row['sessions'],
                    'share' => round(($row['sessions'] / $total) * 100, 1),
                ])
                ->all();
        } catch (Throwable $exception) {
            $this->warn('cidades', $exception);

            return [];
        }
    }

    /**
     * Participação por dispositivo (celular x desktop), bom argumento de venda.
     *
     * @return array<int, array{label: string, sessions: int, share: float}>
     */
    public function devices(): array
    {
        try {
            $rows = $this->remember('devices_30d', fn (): Collection => \Analytics::get(
                Period::days(30),
                metrics: ['sessions'],
                dimensions: ['deviceCategory'],
                maxResults: 10,
                orderBy: [OrderBy::metric('sessions', true)],
            ));

            $rows = collect($rows)
                ->map(fn ($row): array => [
                    'label' => $this->deviceLabel((string) ($row['deviceCategory'] ?? '')),
                    'sessions' => (int) ($row['sessions'] ?? 0),
                ])
                ->filter(fn (array $row): bool => $row['sessions'] > 0)
                ->sortByDesc('sessions')
                ->values();

            $total = (int) $rows->sum('sessions');

            if ($total === 0) {
                return [];
            }

            return $rows
                ->map(fn (array $row): array => [
                    'label' => $row['label'],
                    'sessions' => $row['sessions'],
                    'share' => round(($row['sessions'] / $total) * 100, 1),
                ])
                ->all();
        } catch (Throwable $exception) {
            $this->warn('dispositivos', $exception);

            return [];
        }
    }

    /**
     * Matérias com melhor desempenho. Usa páginas mais vistas no GA e, se a
     * API falhar, cai para o contador local de views.
     *
     * @return array<int, array<string, mixed>>
     */
    public function topArticles(int $limit = 6): array
    {
        $gaViews = [];

        try {
            $rows = $this->remember('top_pages_90d', fn (): Collection => \Analytics::get(
                Period::months(3),
                metrics: ['screenPageViews'],
                dimensions: ['pagePath'],
                maxResults: 60,
                orderBy: [OrderBy::metric('screenPageViews', true)],
            ));

            foreach ($rows as $row) {
                $path = (string) ($row['pagePath'] ?? '');

                if (! preg_match('~^/(?:noticia|blog/artigo)/([^/?#]+)/?~', $path, $matches)) {
                    continue;
                }

                $slug = $matches[1];
                $views = (int) ($row['screenPageViews'] ?? 0);

                if ($views > ($gaViews[$slug] ?? 0)) {
                    $gaViews[$slug] = $views;
                }
            }
        } catch (Throwable $exception) {
            $this->warn('páginas mais vistas', $exception);
        }

        $articles = collect();

        if ($gaViews !== []) {
            $slugs = array_keys($gaViews);

            $articles = Post::with('images')
                ->postson()
                ->whereIn('slug', $slugs)
                ->get()
                ->map(fn (Post $post): array => $this->articlePayload($post, $gaViews[$post->slug] ?? 0, true))
                ->sortByDesc('views')
                ->values();
        }

        if ($articles->count() < $limit) {
            $usedIds = $articles->pluck('id')->all();

            $fallback = Post::with('images')
                ->postson()
                ->whereIn('type', ['noticia', 'artigo'])
                ->when($usedIds !== [], fn ($query) => $query->whereNotIn('id', $usedIds))
                ->orderByDesc('views')
                ->limit($limit - $articles->count())
                ->get()
                ->map(fn (Post $post): array => $this->articlePayload($post, (int) $post->views, false));

            $articles = $articles->concat($fallback)->values();
        }

        return $articles->take($limit)->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function networks(Config $config, array $social): array
    {
        $networks = [
            [
                'key' => 'instagram',
                'label' => 'Instagram',
                'icon' => 'fa-brands fa-instagram',
                'color' => 'from-fuchsia-500 to-rose-500',
                'url' => $config->instagram,
                'followers' => $social['instagram']['followers'] ?? null,
            ],
            [
                'key' => 'facebook',
                'label' => 'Facebook',
                'icon' => 'fa-brands fa-facebook-f',
                'color' => 'from-blue-600 to-blue-500',
                'url' => $config->facebook,
                'followers' => $social['facebook']['followers'] ?? null,
            ],
            [
                'key' => 'youtube',
                'label' => 'YouTube',
                'icon' => 'fa-brands fa-youtube',
                'color' => 'from-red-600 to-red-500',
                'url' => $config->youtube,
                'followers' => $config->social_youtube_followers !== null
                    ? (int) $config->social_youtube_followers
                    : null,
            ],
            [
                'key' => 'x',
                'label' => 'X / Twitter',
                'icon' => 'fa-brands fa-x-twitter',
                'color' => 'from-slate-800 to-slate-600',
                'url' => $config->twitter,
                'followers' => $config->social_x_followers !== null
                    ? (int) $config->social_x_followers
                    : null,
            ],
            [
                'key' => 'tiktok',
                'label' => 'TikTok',
                'icon' => 'fa-brands fa-tiktok',
                'color' => 'from-slate-900 to-cyan-500',
                'url' => null,
                'followers' => $config->social_tiktok_followers !== null
                    ? (int) $config->social_tiktok_followers
                    : null,
            ],
        ];

        return array_values(array_filter(
            $networks,
            fn (array $network): bool => ! empty($network['url']) || $network['followers'] !== null
        ));
    }

    /**
     * Formatos de anúncio com preço. Os banners vêm da tabela `plans`
     * (editáveis no painel); conteúdo e redes entram como itens sob consulta.
     *
     * @return array<int, array<string, mixed>>
     */
    public function offers(): array
    {
        try {
            $plans = Plan::query()
                ->where('active', true)
                ->orderByDesc('highlight')
                ->orderBy('sort_order')
                ->orderByRaw('price is null')
                ->orderBy('price')
                ->limit(6)
                ->get()
                ->map(fn (Plan $plan): array => [
                    'name' => $this->displayName($plan),
                    'description' => $plan->description ?: $this->defaultPlanDescription($plan),
                    'price' => $plan->price !== null ? (float) $plan->price : null,
                    'size' => $plan->width && $plan->height ? "{$plan->width} × {$plan->height} px" : null,
                    'highlight' => (bool) $plan->highlight,
                    'badge' => (bool) $plan->highlight ? 'Mais procurado' : null,
                    'icon' => 'fa-solid fa-image',
                ])
                ->all();
        } catch (Throwable $exception) {
            $this->warn('planos de anúncio', $exception);

            $plans = [];
        }

        return array_merge($plans, [
            [
                'name' => 'Matéria patrocinada',
                'description' => 'Conteúdo produzido com a sua marca, publicado no portal e divulgado nas redes sociais e no feed.',
                'price' => null,
                'size' => 'Conteúdo + redes sociais',
                'highlight' => false,
                'badge' => null,
                'icon' => 'fa-solid fa-newspaper',
            ],
            [
                'name' => 'Post e Stories no Instagram',
                'description' => 'Card exclusivo no feed ou sequência de stories com link e chamada para ação.',
                'price' => null,
                'size' => 'Instagram',
                'highlight' => false,
                'badge' => null,
                'icon' => 'fa-solid fa-mobile-screen',
            ],
        ]);
    }

    public function contentCount(): int
    {
        try {
            return Post::postson()->whereIn('type', ['noticia', 'artigo'])->count();
        } catch (Throwable $exception) {
            $this->warn('contagem de conteúdo', $exception);

            return 0;
        }
    }

    /**
     * @return array<string, int|float>
     */
    private function totals(Period $period): array
    {
        $row = \Analytics::get($period, [
            'sessions',
            'totalUsers',
            'newUsers',
            'screenPageViews',
            'averageSessionDuration',
            'engagementRate',
        ])->first() ?? [];

        return [
            'sessions' => (int) ($row['sessions'] ?? 0),
            'users' => (int) ($row['totalUsers'] ?? 0),
            'newUsers' => (int) ($row['newUsers'] ?? 0),
            'pageViews' => (int) ($row['screenPageViews'] ?? 0),
            'avgDuration' => (float) ($row['averageSessionDuration'] ?? 0),
            'engagementRate' => (float) ($row['engagementRate'] ?? 0),
        ];
    }

    private function growth(int|float $current, int|float $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * @return array<string, mixed>
     */
    private function articlePayload(Post $post, int $views, bool $fromAnalytics): array
    {
        $isNews = $post->type === 'noticia';

        return [
            'id' => $post->id,
            'title' => $post->title,
            'type' => $isNews ? 'Notícia' : 'Artigo',
            'url' => $isNews
                ? route('web.noticia', ['slug' => $post->slug])
                : route('web.blog.artigo', ['slug' => $post->slug]),
            'cover' => $post->coverUrl(),
            'views' => $views,
            'fromAnalytics' => $fromAnalytics,
        ];
    }

    private function defaultPlanDescription(Plan $plan): string
    {
        return match ($plan->slug) {
            'home_top' => 'Primeira dobra da home, antes das principais notícias.',
            'home_center' => 'Meio da home, entre os blocos de notícias.',
            'home_footer' => 'Rodapé da home, após as últimas notícias.',
            'home_sidebar' => 'Coluna lateral da home, ao lado das notícias.',
            'post_sidebar' => 'Coluna lateral das notícias, presente em todas as matérias.',
            'post_footer' => 'Rodapé das notícias, após o conteúdo da matéria.',
            'article_sidebar' => 'Coluna lateral dos artigos do blog.',
            'article_footer' => 'Rodapé dos artigos do blog.',
            'articles_footer' => 'Rodapé da listagem de artigos.',
            'waves_sidebar' => 'Coluna lateral do Boletim das Ondas.',
            default => 'Banner exibido em local de alta visibilidade no portal.',
        };
    }

    /**
     * Nome comercial exibido na página pública (o nome técnico fica no painel).
     */
    private function displayName(Plan $plan): string
    {
        return match ($plan->slug) {
            'home_top' => 'Topo da home',
            'home_center' => 'Meio da home',
            'home_footer' => 'Rodapé da home',
            'home_sidebar' => 'Lateral da home',
            'post_sidebar' => 'Lateral das notícias',
            'post_footer' => 'Rodapé das notícias',
            'article_sidebar' => 'Lateral dos artigos',
            'article_footer' => 'Rodapé dos artigos',
            'articles_footer' => 'Rodapé do blog',
            'waves_sidebar' => 'Lateral do boletim das ondas',
            default => $plan->name,
        };
    }

    private function deviceLabel(string $category): string
    {
        return match (strtolower($category)) {
            'mobile' => 'Celular',
            'desktop' => 'Computador',
            'tablet' => 'Tablet',
            'tv' => 'TV',
            '' => 'Não informado',
            default => ucfirst($category),
        };
    }

    /**
     * Cacheia cada bloco separadamente para que uma falha não descarte os demais.
     */
    private function remember(string $key, \Closure $callback): mixed
    {
        return cache()->remember(
            'media_kit_'.$key,
            now()->addMinutes(self::CACHE_MINUTES),
            $callback
        );
    }

    private function warn(string $block, Throwable $exception): void
    {
        Log::warning("Mídia kit: falha ao carregar {$block}: ".$exception->getMessage());
    }
}
