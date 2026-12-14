<?php

namespace App\Console\Commands;

use App\Models\Config;
use App\Services\MediaKitService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Aquece o cache da página "Anuncie" (mídia kit).
 *
 * As consultas ao Google Analytics e à Meta Graph API levam alguns segundos e
 * podem estourar o limite de execução do PHP-FPM quando o cache está frio (por
 * exemplo, logo após um deploy). Rodando este comando pelo scheduler, quem
 * visita a página sempre encontra os blocos já calculados.
 */
class AquecerMidiaKit extends Command
{
    protected $signature = 'midia-kit:aquecer';

    protected $description = 'Recalcula e cacheia os números do mídia kit (/anunciar)';

    public function handle(MediaKitService $mediaKit): int
    {
        $config = Config::query()->first();

        if (! $config) {
            $this->warn('Configuração do site não encontrada.');

            return self::SUCCESS;
        }

        try {
            $data = $mediaKit->build($config);
        } catch (Throwable $exception) {
            $this->error('Falha ao aquecer o mídia kit: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Mídia kit aquecido: %s usuários em 30 dias, %d matérias em destaque.',
            number_format((int) ($data['site']['users'] ?? 0), 0, ',', '.'),
            count($data['topArticles'] ?? [])
        ));

        return self::SUCCESS;
    }
}
