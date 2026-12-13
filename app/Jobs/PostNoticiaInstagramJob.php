<?php

namespace App\Jobs;

use App\Models\Post;
use App\Services\GerarNoticiaCardService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PostNoticiaInstagramJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;

    public int $tries = 1;

    public function __construct(public int $postId)
    {
    }

    public function handle(GerarNoticiaCardService $cards): void
    {
        $webhook = (string) config('services.make.news_webhook');

        if ($webhook === '') {
            Log::info('PostNoticiaInstagram: MAKE_NEWS_WEBHOOK_URL não configurado, ignorando.', [
                'post' => $this->postId,
            ]);

            return;
        }

        $post = Post::find($this->postId);

        if (! $post || $post->type !== 'noticia' || ! $post->status) {
            return;
        }

        if ($post->instagram_posted_at !== null) {
            return;
        }

        $card = $cards->handle($post);

        $payload = [
            'image'      => $card['url'],
            'title'      => $post->title,
            'url'        => route('web.noticia', ['slug' => $post->slug]),
            'caption'    => $this->caption($post),
            'post_id'    => $post->id,
            // Chamada de volta para o Make apagar o card depois de publicar.
            'delete_url' => url('/api/cards/clean'),
        ];

        try {
            $response = Http::timeout(20)
                ->asJson()
                ->acceptJson()
                ->post($webhook, $payload);
        } catch (Throwable $exception) {
            Log::error('PostNoticiaInstagram: falha ao enviar para o Make', [
                'post' => $post->id,
                'erro' => $exception->getMessage(),
            ]);

            return;
        }

        if ($response->failed()) {
            Log::error('PostNoticiaInstagram: Make retornou erro', [
                'post'   => $post->id,
                'status' => $response->status(),
                'body'   => mb_substr($response->body(), 0, 500),
            ]);

            return;
        }

        // Marca como enviado para não publicar o mesmo card novamente.
        Post::whereKey($post->getKey())
            ->whereNull('instagram_posted_at')
            ->update(['instagram_posted_at' => now()]);

        Log::info('PostNoticiaInstagram: card enviado para o Make', [
            'post'   => $post->id,
            'titulo' => $post->title,
        ]);
    }

    private function caption(Post $post): string
    {
        $url = route('web.noticia', ['slug' => $post->slug]);

        return trim($post->title)
            . "\n\n"
            . "Leia a matéria completa: " . $url
            . "\n\n"
            . "#ubatuba #litoralnorte #noticias";
    }
}
