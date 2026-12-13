<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Typography\FontFactory;

class CardBalneabilidadeGeneratorService
{
    /**
     * Posições (x, y) de cada valor no template 1024x1024.
     * x é onde o valor começa a ser escrito (logo após o rótulo "Resultados:" etc).
     * y é a posição vertical, alinhada com a linha de base de cada rótulo.
     *
     * Ajuste estes valores conforme o template real — foram calibrados
     * visualmente a partir do card de exemplo enviado.
     */
    private const POSITIONS = [
        'resultados' => ['x' => 839, 'y' => 126],
        'proprias'   => ['x' => 790, 'y' => 204],
        'improprias' => ['x' => 838, 'y' => 252],
        'resumo'     => ['x' => 638, 'y' => 320],
        'data'       => ['x' => 717, 'y' => 802],
    ];

    public function __construct(
        private ImageManager $imageManager
    ) {}

    public function make(array $data, string $template = 'card-balneabilidade.png'): string
    {
        $image = $this->readTemplate($template);

        $this->drawValue($image, (string) ($data['resultados'] ?? '-'), self::POSITIONS['resultados'], 32);
        $this->drawValue($image, (string) ($data['proprias'] ?? '-'), self::POSITIONS['proprias'], 32);
        $this->drawValue($image, (string) ($data['improprias'] ?? '-'), self::POSITIONS['improprias'], 32);
        $this->drawValue($image, (string) ($data['ultima_atualizacao'] ?? '-'), self::POSITIONS['data'], 28);

        if (!empty($data['message'])) {
            $this->drawResumo($image, $data['message'], self::POSITIONS['resumo']);
        }

        $fileName = Str::uuid() . '.png';
        // Pasta própria para não se misturar aos cards de notícias (cards/),
        // permitindo uma limpeza pontual via /api/cleanup?type=balneabilidade.
        $relativePath = "balneabilidade/{$fileName}";

        Storage::disk()->put($relativePath, (string) $image->toPng());

        return Storage::disk()->url($relativePath);
    }

    /**
     * Lê o template do arquivo local (desenvolvimento) ou do disco padrão
     * (R2 em produção), necessário porque o container não tem volume persistente.
     */
    private function readTemplate(string $template): ImageInterface
    {
        $templatePath = storage_path("app/templates/{$template}");

        if (is_file($templatePath)) {
            return $this->imageManager->read($templatePath);
        }

        $path = "templates/{$template}";
        $disk = Storage::disk();

        if (! $disk->exists($path)) {
            throw new \RuntimeException("Template não encontrado: {$template}");
        }

        $contents = $disk->get($path);

        if ($contents === null || $contents === '') {
            throw new \RuntimeException("Template não encontrado: {$template}");
        }

        return $this->imageManager->read($contents);
    }

    /**
     * Desenha um único valor (número ou data) na posição indicada,
     * alinhado à esquerda a partir do ponto x (logo após o rótulo).
     */
    private function drawValue(ImageInterface $image, string $text, array $position, int $size = 32): void
    {
        $image->text($text, $position['x'], $position['y'], function (FontFactory $font) use ($size) {
            $font->filename(public_path('fonts/Inter-Bold.ttf'));
            $font->size($size);
            $font->color('#1e293b'); // slate-800, mesmo tom escuro dos rótulos no card
            $font->align('left');
            $font->valign('middle');
        });
    }

    /**
     * Desenha o texto-resumo (ex: "✅ Nenhuma praia está imprópria..." ou
     * "⚠️ Hoje as praias X, Y estão impróprias...") com quebra automática
     * de linha, já que o tamanho varia bastante conforme a quantidade
     * de praias impróprias listadas.
     */
    private function drawResumo(ImageInterface $image, string $text, array $position): void
    {
        $image->text($text, $position['x'], $position['y'], function (FontFactory $font) {
            $font->filename(public_path('fonts/Inter-Bold.ttf'));
            $font->size(26);
            $font->color('#1e293b');
            $font->align('left');
            $font->valign('top');
            $font->lineHeight(2);
            $font->wrap(330); // largura máxima em pixels antes de quebrar linha (ajuste conforme o card)
        });
    }
}