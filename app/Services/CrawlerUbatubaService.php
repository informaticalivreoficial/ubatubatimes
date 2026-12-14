<?php

namespace App\Services;

use App\Jobs\PostNoticiaInstagramJob;
use App\Models\Post;
use App\Models\PostGb;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

class CrawlerUbatubaService
{
    private const BASE_URL = 'https://www.ubatuba.sp.gov.br';

    private const LISTING_URL = self::BASE_URL . '/noticias/';

    private const AUTHOR_ID = 1;

    private const CAT_PAI = 56;

    private const CATEGORY = 73;

    /**
     * Notícias mais antigas que isso são ignoradas para não publicar um lote
     * retroativo caso o crawler fique fora do ar por alguns dias.
     */
    private const MAX_AGE_DAYS = 2;

    public function run(): void
    {
        $client = HttpClient::create([
            'timeout' => 30,
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (compatible; UbatubaTimes/1.0)',
            ],
        ]);

        $manager = new ImageManager(new Driver());

        try {
            $response = $client->request('GET', self::LISTING_URL);
            $crawler = new Crawler($response->getContent());
            $items = $crawler->filter('article.news-card');

            if ($items->count() === 0) {
                Log::warning('CrawlerUbatuba: nenhuma notícia encontrada');

                return;
            }

            $items->each(function (Crawler $item) use ($client, $manager): void {
                try {
                    $this->processItem($item, $client, $manager);
                } catch (Throwable $exception) {
                    Log::warning('CrawlerUbatuba: erro no item', [
                        'erro' => $exception->getMessage(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Log::error('CrawlerUbatuba: erro geral', [
                'erro' => $exception->getMessage(),
            ]);
        }
    }

    private function processItem(Crawler $item, HttpClientInterface $client, ImageManager $manager): void
    {
        $titleNode = $item->filter('.nc-title');
        $linkNode = $item->filter('a');

        if ($titleNode->count() === 0 || $linkNode->count() === 0) {
            return;
        }

        $title = trim($titleNode->first()->text());
        $link = $this->absoluteUrl($linkNode->first()->attr('href'));
        $slug = Str::slug($title);

        if ($title === '' || $link === null) {
            return;
        }

        $publishAt = $this->parsePublishDate($item);

        if ($publishAt->lt(now()->subDays(self::MAX_AGE_DAYS)->startOfDay())) {
            return;
        }

        if (Post::where('slug', $slug)->orWhere('title', $title)->exists()) {
            return;
        }

        $content = $this->fetchContent($client, $link);

        if ($content === null) {
            return;
        }

        $post = Post::create([
            'type' => 'noticia',
            'autor' => self::AUTHOR_ID,
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'cat_pai' => self::CAT_PAI,
            'category' => self::CATEGORY,
            'status' => 1,
            'publish_at' => $publishAt,
        ]);

        $imageUrl = $this->extractListingImage($item);

        if ($imageUrl !== null) {
            $this->storeCover($client, $manager, $post, $imageUrl);
        }

        // Gera o card da notícia e envia ao Make para publicação no Instagram.
        PostNoticiaInstagramJob::dispatch($post->id);
    }

    private function fetchContent(HttpClientInterface $client, string $link): ?string
    {
        try {
            $response = $client->request('GET', $link);
            $crawler = new Crawler($response->getContent());
            $body = $crawler->filter('.prose');

            if ($body->count() === 0) {
                Log::warning('CrawlerUbatuba: conteúdo não encontrado', [
                    'link' => $link,
                ]);

                return null;
            }

            $html = $body->html();
            $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html) ?? $html;
            $html = preg_replace('#<style\b[^>]*>.*?</style>#is', '', $html) ?? $html;

            return $html
                . '<br><br><small>Fonte: <a href="' . self::BASE_URL . '" target="_blank" rel="noopener">Prefeitura de Ubatuba</a></small>';
        } catch (Throwable $exception) {
            Log::warning('CrawlerUbatuba: erro ao acessar conteúdo', [
                'link' => $link,
                'erro' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function extractListingImage(Crawler $item): ?string
    {
        $imgNode = $item->filter('.nc-img img');

        if ($imgNode->count() === 0) {
            return null;
        }

        $img = $imgNode->attr('src') ?: $imgNode->attr('data-src');
        $img = $this->absoluteUrl($img);

        if ($img === null) {
            return null;
        }

        return preg_replace('/-\d+x\d+(?=\.\w+$)/', '', $img) ?: $img;
    }

    private function storeCover(
        HttpClientInterface $client,
        ImageManager $manager,
        Post $post,
        string $imageUrl
    ): void {
        try {
            $imageContent = $this->downloadImage($client, $imageUrl);

            if ($imageContent === null) {
                return;
            }

            $image = $manager->read($imageContent);
            $image->scaleDown(width: 1920);

            $path = 'posts/noticia/' . $post->id . '/' . Str::slug($post->title) . '.webp';

            Storage::disk()->put($path, (string) $image->toWebp(85));

            PostGb::create([
                'post' => $post->id,
                'cover' => true,
                'path' => $path,
            ]);
        } catch (Throwable $exception) {
            Log::warning('CrawlerUbatuba: erro ao baixar imagem', [
                'img' => $imageUrl,
                'erro' => $exception->getMessage(),
            ]);
        }
    }

    private function downloadImage(HttpClientInterface $client, string $imageUrl): ?string
    {
        try {
            return $client->request('GET', $imageUrl)->getContent();
        } catch (Throwable) {
            $thumbnail = preg_replace('/(\.\w+)$/', '-480x260$1', $imageUrl);

            if (! is_string($thumbnail) || $thumbnail === $imageUrl) {
                return null;
            }

            try {
                return $client->request('GET', $thumbnail)->getContent();
            } catch (Throwable) {
                return null;
            }
        }
    }

    private function parsePublishDate(Crawler $item): Carbon
    {
        $dateNode = $item->filter('.nc-date');

        if ($dateNode->count() > 0) {
            $raw = Str::lower(trim($dateNode->first()->text()));

            $months = [
                'jan' => 1, 'fev' => 2, 'mar' => 3, 'abr' => 4,
                'mai' => 5, 'jun' => 6, 'jul' => 7, 'ago' => 8,
                'set' => 9, 'out' => 10, 'nov' => 11, 'dez' => 12,
            ];

            if (preg_match('/(\d{1,2})\s+([a-z]{3,4})\.?\s+(\d{4})/u', $raw, $parts)) {
                $month = $months[substr($parts[2], 0, 3)] ?? null;

                if ($month !== null) {
                    return Carbon::create((int) $parts[3], $month, (int) $parts[1])->startOfDay();
                }
            }

            try {
                return Carbon::createFromFormat('d/m/Y', trim($dateNode->first()->text()))->startOfDay();
            } catch (Throwable) {
                // usa a data atual
            }
        }

        return now();
    }

    private function absoluteUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return self::BASE_URL . '/' . ltrim($url, '/');
    }
}
