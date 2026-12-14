<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Métricas de audiência das redes sociais via Meta Graph API.
 *
 * Dados públicos do Instagram/Facebook (seguidores) e insights de 30 dias
 * (alcance, views, Reels, Stories). Tudo é opcional: quando as credenciais
 * não estão configuradas ou a API falha, o serviço devolve valores nulos e a
 * página "Anuncie" simplesmente esconde os blocos correspondentes.
 */
class MetaInsightsService
{
    private const TIMEOUT = 12;

    /**
     * ID do Instagram resolvido a partir da página quando o configurado
     * estiver ausente ou inválido.
     */
    private ?string $instagramUserIdOverride = null;

    /**
     * Resumo pronto para a view, com cache para não estourar a cota da API
     * a cada visita na página.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        if (! $this->configured()) {
            return $this->emptySummary();
        }

        return cache()->remember(
            'media_kit_meta_insights',
            now()->addMinutes((int) config('services.meta.cache_minutes', 60)),
            fn (): array => $this->fetchSummary()
        );
    }

    public function configured(): bool
    {
        return $this->token() !== ''
            && ($this->instagramUserId() !== '' || $this->facebookPageId() !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchSummary(): array
    {
        $summary = $this->emptySummary();

        if (! $this->configured()) {
            return $summary;
        }

        $instagram = $this->instagramProfile();
        $facebook = $this->facebookPage();

        $summary['instagram'] = $instagram;
        $summary['facebook'] = $facebook;

        if ($instagram !== null) {
            $since = now()->subDays(29)->startOfDay();
            $until = now();

            $summary['reach_30d'] = $this->totalValueMetric('reach', $since, $until);
            $summary['accounts_engaged_30d'] = $this->totalValueMetric('accounts_engaged', $since, $until);

            $views = $this->instagramViews($since, $until);

            $summary['views_30d'] = $views['total'] ?? null;
            $summary['reels_views_30d'] = $views['reels'] ?? null;
            $summary['stories_views_30d'] = $views['stories'] ?? null;
            // A Meta descontinuou "impressions" no Instagram em favor de "views".
            $summary['impressions_30d'] = $summary['views_30d'];
        }

        $summary['updated_at'] = $this->hasAnyNumber($summary) ? now() : null;
        $summary['available'] = $summary['updated_at'] !== null;

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    public function emptySummary(): array
    {
        return [
            'available' => false,
            'configured' => $this->configured(),
            'instagram' => ['followers' => null, 'media' => null],
            'facebook' => ['followers' => null, 'likes' => null],
            'reach_30d' => null,
            'impressions_30d' => null,
            'views_30d' => null,
            'reels_views_30d' => null,
            'stories_views_30d' => null,
            'accounts_engaged_30d' => null,
            'updated_at' => null,
        ];
    }

    /**
     * @return array{followers: int|null, media: int|null}|null
     */
    private function instagramProfile(): ?array
    {
        $id = $this->instagramUserId();

        if ($id !== '') {
            $payload = $this->request("/{$id}", [
                'fields' => 'followers_count,media_count',
            ]);

            if ($payload !== null && isset($payload['followers_count'])) {
                return [
                    'followers' => (int) $payload['followers_count'],
                    'media' => isset($payload['media_count']) ? (int) $payload['media_count'] : null,
                ];
            }
        }

        // A página expõe a conta profissional do Instagram vinculada a ela.
        // Isso evita quebrar quando META_INSTAGRAM_USER_ID está vazio ou errado.
        $pageId = $this->facebookPageId();

        if ($pageId === '') {
            return null;
        }

        $page = $this->request("/{$pageId}", [
            'fields' => 'instagram_business_account{id,username,followers_count,media_count}',
        ]);

        $instagram = $page['instagram_business_account'] ?? null;

        if (! is_array($instagram) || empty($instagram['id'])) {
            return null;
        }

        $this->instagramUserIdOverride = (string) $instagram['id'];

        return [
            'followers' => isset($instagram['followers_count']) ? (int) $instagram['followers_count'] : null,
            'media' => isset($instagram['media_count']) ? (int) $instagram['media_count'] : null,
        ];
    }

    /**
     * @return array{followers: int|null, likes: int|null}|null
     */
    private function facebookPage(): ?array
    {
        if ($this->facebookPageId() === '') {
            return null;
        }

        $payload = $this->request("/{$this->facebookPageId()}", [
            'fields' => 'followers_count,fan_count',
        ]);

        if ($payload === null) {
            return null;
        }

        return [
            'followers' => isset($payload['followers_count']) ? (int) $payload['followers_count'] : null,
            'likes' => isset($payload['fan_count']) ? (int) $payload['fan_count'] : null,
        ];
    }

    private function totalValueMetric(string $metric, CarbonInterface $since, CarbonInterface $until): ?int
    {
        $payload = $this->request("/{$this->instagramUserId()}/insights", [
            'metric' => $metric,
            'period' => 'day',
            'metric_type' => 'total_value',
            'since' => $since->timestamp,
            'until' => $until->timestamp,
        ]);

        return $this->sumValues($payload);
    }

    private function sumDailyMetric(string $metric, CarbonInterface $since, CarbonInterface $until): ?int
    {
        $payload = $this->request("/{$this->instagramUserId()}/insights", [
            'metric' => $metric,
            'period' => 'day',
            'since' => $since->timestamp,
            'until' => $until->timestamp,
        ]);

        return $this->sumValues($payload);
    }

    /**
     * Views totais e separadas por Reels/Stories nos últimos 30 dias.
     *
     * A API expõe o total por `metric_type=total_value` com breakdown por
     * `media_product_type`. Quando isso não está disponível para a conta,
     * caímos para a soma diária e, por último, para as mídias publicadas.
     *
     * @return array{total?: int, reels?: int, stories?: int}
     */
    private function instagramViews(CarbonInterface $since, CarbonInterface $until): array
    {
        $payload = $this->request("/{$this->instagramUserId()}/insights", [
            'metric' => 'views',
            'period' => 'day',
            'metric_type' => 'total_value',
            'breakdown' => 'media_product_type',
            'since' => $since->timestamp,
            'until' => $until->timestamp,
        ]);

        $breakdown = $this->breakdownValues($payload);

        if ($breakdown !== []) {
            return $breakdown;
        }

        $total = $this->sumDailyMetric('views', $since, $until);

        if ($total !== null) {
            return ['total' => $total];
        }

        return $this->viewsFromPublishedMedia($since);
    }

    /**
     * Plano B: soma as views das mídias publicadas nos últimos 30 dias.
     *
     * @return array{total?: int, reels?: int, stories?: int}
     */
    private function viewsFromPublishedMedia(CarbonInterface $since): array
    {
        $payload = $this->request("/{$this->instagramUserId()}/media", [
            'fields' => 'media_product_type,created_time,insights.metric(views)',
            'limit' => 50,
        ]);

        $items = $payload['data'] ?? null;

        if (! is_array($items)) {
            return [];
        }

        $result = ['total' => 0];

        foreach ($items as $item) {
            $createdAt = isset($item['created_time']) ? strtotime((string) $item['created_time']) : null;

            if ($createdAt === null || $createdAt < $since->timestamp) {
                continue;
            }

            $views = $this->sumValues($item['insights'] ?? null);

            if ($views === null) {
                continue;
            }

            $result['total'] += $views;

            $key = $this->normalizeProductType($item['media_product_type'] ?? null);

            if ($key !== null) {
                $result[$key] = ($result[$key] ?? 0) + $views;
            }
        }

        return $result['total'] > 0 ? $result : [];
    }

    /**
     * Extrai valores de uma resposta de insights, somando o período diário.
     */
    private function sumValues(?array $payload): ?int
    {
        $row = $payload['data'][0] ?? null;

        if (! is_array($row)) {
            return null;
        }

        $total = 0;
        $found = false;

        foreach ($row['values'] ?? [] as $value) {
            if (! is_array($value) || ! isset($value['value']) || ! is_numeric($value['value'])) {
                continue;
            }

            $total += (int) $value['value'];
            $found = true;
        }

        if (isset($row['total_value']['value']) && is_numeric($row['total_value']['value'])) {
            return (int) $row['total_value']['value'];
        }

        return $found ? $total : null;
    }

    /**
     * Interpreta a resposta de `metric_type=total_value` com breakdown de
     * `media_product_type`, retornando total, reels e stories.
     *
     * @return array{total?: int, reels?: int, stories?: int}
     */
    private function breakdownValues(?array $payload): array
    {
        $row = $payload['data'][0] ?? null;

        if (! is_array($row)) {
            return [];
        }

        $result = [];

        // Formato novo: total_value.breakdowns[].results[].
        foreach ($row['total_value']['breakdowns'] ?? [] as $breakdown) {
            foreach ($breakdown['results'] ?? [] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $key = $this->normalizeProductType($item['dimension_values'][0] ?? null);
                $value = $item['value'] ?? null;

                if ($key === null || ! is_numeric($value)) {
                    continue;
                }

                $result[$key] = ($result[$key] ?? 0) + (int) $value;
            }
        }

        // Formato diário com breakdown em cada valor.
        foreach ($row['values'] ?? [] as $value) {
            foreach ($value['breakdowns'] ?? [] as $breakdown) {
                foreach ($breakdown['results'] ?? [] as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $key = $this->normalizeProductType($item['dimension_values'][0] ?? null);
                    $amount = $item['value'] ?? null;

                    if ($key === null || ! is_numeric($amount)) {
                        continue;
                    }

                    $result[$key] = ($result[$key] ?? 0) + (int) $amount;
                }
            }
        }

        $total = $this->sumValues($payload);

        if ($total !== null) {
            $result['total'] = $total;
        }

        return $result;
    }

    private function normalizeProductType(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        return match (strtoupper($value)) {
            'REELS', 'REEL' => 'reels',
            'STORY', 'STORIES' => 'stories',
            'FEED', 'POST', 'CAROUSEL_CONTAINER', 'AD' => 'feed',
            default => strtolower($value),
        };
    }

    /**
     * Executa uma chamada à Graph API e devolve o JSON, ou null em falha.
     */
    private function request(string $path, array $query): ?array
    {
        try {
            $response = Http::timeout(self::TIMEOUT)
                ->acceptJson()
                ->get($this->baseUrl().$path, array_merge($query, [
                    'access_token' => $this->token(),
                ]));
        } catch (Throwable $exception) {
            Log::warning('MetaInsights: falha de conexão', [
                'path' => $path,
                'erro' => $exception->getMessage(),
            ]);

            return null;
        }

        if ($response->failed()) {
            Log::warning('MetaInsights: API retornou erro', [
                'path' => $path,
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 300),
            ]);

            return null;
        }

        $json = $response->json();

        return is_array($json) ? $json : null;
    }

    private function baseUrl(): string
    {
        return 'https://graph.facebook.com/'.trim((string) config('services.meta.graph_version', 'v23.0'), '/');
    }

    private function token(): string
    {
        return (string) config('services.meta.access_token');
    }

    private function instagramUserId(): string
    {
        return $this->instagramUserIdOverride ?? (string) config('services.meta.instagram_user_id');
    }

    private function facebookPageId(): string
    {
        return (string) config('services.meta.facebook_page_id');
    }

    /**
     * @param array<string, mixed> $summary
     */
    private function hasAnyNumber(array $summary): bool
    {
        foreach ([
            $summary['instagram']['followers'] ?? null,
            $summary['facebook']['followers'] ?? null,
            $summary['reach_30d'] ?? null,
            $summary['views_30d'] ?? null,
            $summary['reels_views_30d'] ?? null,
            $summary['stories_views_30d'] ?? null,
            $summary['accounts_engaged_30d'] ?? null,
        ] as $value) {
            if ($value !== null) {
                return true;
            }
        }

        return false;
    }
}
