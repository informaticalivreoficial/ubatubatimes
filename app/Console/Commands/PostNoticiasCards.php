<?php

namespace App\Console\Commands;

use App\Jobs\PostNoticiaInstagramJob;
use App\Models\Post;
use Illuminate\Console\Command;

class PostNoticiasCards extends Command
{
    protected $signature = 'noticias:postar-cards
        {--limit=3 : Máximo de cards enviados por execução}
        {--days=2 : Janela em dias para buscar notícias pendentes}';

    protected $description = 'Reenvia ao Make os cards de notícias que ainda não foram publicados no Instagram';

    /**
     * Rede de segurança do envio automático feito pelos crawlers: pega
     * notícias recentes sem instagram_posted_at (ex.: Make fora do ar na
     * hora da criação) e dispara o job novamente.
     */
    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $days  = max(1, (int) $this->option('days'));

        $posts = Post::query()
            ->where('type', 'noticia')
            ->where('status', 1)
            ->whereNull('instagram_posted_at')
            ->where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        if ($posts->isEmpty()) {
            $this->info('Nenhum card de notícia pendente.');

            return self::SUCCESS;
        }

        foreach ($posts as $post) {
            PostNoticiaInstagramJob::dispatch($post->id);

            $this->info("Card enfileirado: #{$post->id} - {$post->title}");
        }

        return self::SUCCESS;
    }
}
