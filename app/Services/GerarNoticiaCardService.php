<?php

namespace App\Services;

use App\Models\Config;
use App\Models\Post;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Geometry\Factories\RectangleFactory;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Typography\FontFactory;
use Throwable;

class GerarNoticiaCardService
{
    private const WIDTH = 1080;

    private const HEIGHT = 1080;

    /**
     * Altura da faixa de marca no topo do card.
     */
    private const BRAND_HEIGHT = 104;

    /**
     * Altura da logomarca dentro da faixa de marca.
     */
    private const BRAND_LOGO_HEIGHT = 64;

    /**
     * Margem e respiro interno do selo branco que apoia a logomarca.
     */
    private const BRAND_MARGIN_X = 48;

    private const BRAND_PADDING_X = 16;

    private const BRAND_PADDING_Y = 12;

    /**
     * Diretório relativo dentro de storage/app/public onde os cards
     * são salvos. Acessível publicamente via storage:link.
     */
    private const STORAGE_DIR = 'cards';

    private ImageManager $image;

    private string $fontBold;

    private string $fontRegular;

    public function __construct()
    {
        $this->image       = new ImageManager(new Driver());
        $this->fontBold    = public_path('fonts/Roboto-Bold.ttf');
        $this->fontRegular = public_path('fonts/Roboto-Regular.ttf');
    }

    /**
     * Gera o card 1080x1080 da notícia usando a imagem de capa como fundo
     * e o título sobreposto. Sem capa, monta um card com fundo da marca.
     *
     * @return array{path: string, url: string}
     */
    public function handle(Post $post): array
    {
        $img = $this->baseImage($post);

        $this->drawOverlay($img);
        $this->drawBrand($img);
        $this->drawTitle($img, (string) $post->title);
        $this->drawFooter($img);

        $filename     = 'noticia-' . $post->id . '-' . now()->format('YmdHis') . '-' . Str::random(6) . '.jpg';
        $relativePath = self::STORAGE_DIR . '/' . $filename;

        Storage::disk()->makeDirectory(self::STORAGE_DIR);
        Storage::disk()->put($relativePath, (string) $img->toJpeg(90));

        return [
            'path' => Storage::disk()->path($relativePath),
            'url'  => Storage::disk()->url($relativePath),
        ];
    }

    // =========================
    // FUNDO
    // =========================

    private function baseImage(Post $post): ImageInterface
    {
        $coverPath = $this->coverPath($post);

        if ($coverPath !== null) {
            try {
                return $this->image
                    ->read(Storage::disk()->get($coverPath))
                    ->cover(self::WIDTH, self::HEIGHT);
            } catch (Throwable $exception) {
                Log::warning('GerarNoticiaCard: erro ao ler capa', [
                    'post' => $post->id,
                    'path' => $coverPath,
                    'erro' => $exception->getMessage(),
                ]);
            }
        }

        return $this->image->create(self::WIDTH, self::HEIGHT)->fill('#0f172a');
    }

    private function coverPath(Post $post): ?string
    {
        $images = $post->relationLoaded('images')
            ? $post->getRelation('images')
            : $post->images()->get();

        $cover = $images->where('cover', 1)->first() ?? $images->first();

        if (! $cover || empty($cover->path)) {
            return null;
        }

        return Storage::disk()->exists($cover->path) ? $cover->path : null;
    }

    // =========================
    // SOBREPOSIÇÕES
    // =========================

    private function drawOverlay(ImageInterface $img): void
    {
        // Faixa escura no rodapé para o título ficar legível sobre a foto.
        $img->drawRectangle(0, 540, function (RectangleFactory $rectangle) {
            $rectangle->size(self::WIDTH, 540);
            $rectangle->background('rgba(0, 0, 0, 0.65)');
        });
    }

    private function drawBrand(ImageInterface $img): void
    {
        $img->drawRectangle(0, 0, function (RectangleFactory $rectangle) {
            $rectangle->size(self::WIDTH, self::BRAND_HEIGHT);
            $rectangle->background('rgba(0, 0, 0, 0.45)');
        });

        $logo = $this->brandLogo();

        if ($logo === null) {
            $this->drawBrandText($img);

            return;
        }

        $badgeWidth  = $logo->width() + (self::BRAND_PADDING_X * 2);
        $badgeHeight = $logo->height() + (self::BRAND_PADDING_Y * 2);
        $badgeX      = self::BRAND_MARGIN_X;
        $badgeY      = (int) round((self::BRAND_HEIGHT - $badgeHeight) / 2);

        // Selo branco para a logomarca colorida ficar legível sobre a foto.
        $img->drawRectangle($badgeX, $badgeY, function (RectangleFactory $rectangle) use ($badgeWidth, $badgeHeight) {
            $rectangle->size($badgeWidth, $badgeHeight);
            $rectangle->background('rgba(255, 255, 255, 0.96)');
        });

        $img->place(
            $logo,
            'top-left',
            $badgeX + self::BRAND_PADDING_X,
            $badgeY + self::BRAND_PADDING_Y,
        );
    }

    /**
     * Carrega a logomarca configurada no painel (Config::logo). Retorna null
     * quando não há logo cadastrado, o arquivo não existe ou falha a leitura,
     * permitindo que o card caia no nome do site.
     */
    private function brandLogo(): ?ImageInterface
    {
        try {
            $path = Config::find(1)?->logo;

            if (! is_string($path) || $path === '' || ! Storage::disk()->exists($path)) {
                return null;
            }

            $logo = $this->image
                ->read(Storage::disk()->get($path))
                ->scale(height: self::BRAND_LOGO_HEIGHT);

            $maxWidth = self::WIDTH - (self::BRAND_MARGIN_X * 2) - (self::BRAND_PADDING_X * 2);

            return $logo->width() > $maxWidth ? $logo->scale(width: $maxWidth) : $logo;
        } catch (Throwable $exception) {
            Log::warning('GerarNoticiaCard: erro ao carregar a logomarca', [
                'erro' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function drawBrandText(ImageInterface $img): void
    {
        $img->text(mb_strtoupper(Str::headline((string) config('app.name'))), 60, (int) (self::BRAND_HEIGHT / 2), function (FontFactory $font) {
            $font->filename($this->fontBold);
            $font->size(38);
            $font->color('#ffffff');
            $font->align('left');
            $font->valign('middle');
        });
    }

    // =========================
    // TÍTULO
    // =========================

    private function drawTitle(ImageInterface $img, string $title): void
    {
        $title = trim((string) preg_replace('/\s+/', ' ', $title));
        $title = Str::limit($title, 160, '…');

        $size     = $this->titleSize($title);
        $maxChars = max(12, (int) floor(940 / ($size * 0.52)));
        $lines    = $this->wrapText($title, $maxChars);
        $lineHeight = (int) round($size * 1.3);

        // Bloco alinhado à base, acima do rodapé.
        $bottom = 960;
        $top    = $bottom - (count($lines) * $lineHeight);

        foreach ($lines as $index => $line) {
            $y = $top + (int) round($lineHeight / 2) + $index * $lineHeight;

            $img->text($line, 60, $y, function (FontFactory $font) use ($size) {
                $font->filename($this->fontBold);
                $font->size($size);
                $font->color('#ffffff');
                $font->align('left');
                $font->valign('middle');
            });
        }
    }

    private function titleSize(string $title): int
    {
        $length = mb_strlen($title);

        return match (true) {
            $length <= 55  => 68,
            $length <= 85  => 56,
            $length <= 120 => 48,
            default        => 40,
        };
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, int $maxChars): array
    {
        $lines   = [];
        $current = '';

        foreach (preg_split('/\s+/', $text) ?: [] as $word) {
            $candidate = $current === '' ? $word : $current . ' ' . $word;

            if ($current === '' || mb_strlen($candidate) <= $maxChars) {
                $current = $candidate;
                continue;
            }

            $lines[] = $current;
            $current = $word;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return array_slice($lines, 0, 5);
    }

    // =========================
    // RODAPÉ
    // =========================

    private function drawFooter(ImageInterface $img): void
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        $text = $host ?: 'ubatubatimes.com.br';

        $img->text($text, 60, 1020, function (FontFactory $font) {
            $font->filename($this->fontRegular);
            $font->size(28);
            $font->color('#cbd5e1');
            $font->align('left');
            $font->valign('middle');
        });
    }
}
