<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Config;
use App\Models\Post;
use Illuminate\Http\Response;

class RssFeedController extends Controller
{
    /**
     * Quantidade máxima de publicações no feed.
     */
    private const POSTS_LIMIT = 30;

    /**
     * Gera o feed RSS 2.0 com as publicações mais recentes.
     */
    public function feed(): Response
    {
        $config = Config::query()->find(1);

        $posts = Post::query()
            ->with(['categoryObject', 'userObject', 'images'])
            ->whereIn('type', ['noticia', 'artigo'])
            ->postson()
            ->orderByDesc('created_at')
            ->limit(self::POSTS_LIMIT)
            ->get();

        $xml = view('web.feed', [
            'config' => $config,
            'posts'  => $posts,
        ])->render();

        // Remove linhas em branco geradas pelas diretivas Blade, mantendo o XML limpo.
        $xml = preg_replace('/^[ \t]*\R/m', '', (string) $xml);

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
