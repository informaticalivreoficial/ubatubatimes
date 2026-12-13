<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CleanupController extends Controller
{
    public function clean(Request $request)
    {
        $request->validate([
            'type' => 'required|in:card,boletim,balneabilidade,all',
        ]);

        $folders = match ($request->type) {
            'card' => ['cards'],
            'boletim' => ['boletins'],
            'balneabilidade' => ['balneabilidade'],
            'all' => ['cards', 'boletins', 'balneabilidade'],
        };

        $removed = 0;

        foreach ($folders as $folder) {
            $files = Storage::disk()->allFiles($folder);

            $removed += count($files);

            if (!empty($files)) {
                Storage::disk()->delete($files);
            }
        }

        return response()->json([
            'success' => true,
            'removed' => $removed,
        ]);
    }

    /**
     * Remove apenas o card gerado para uma notícia (cards/noticia-{id}-*),
     * preservando cards de outras notícias ainda pendentes de postagem.
     */
    public function cleanPostCard(Request $request)
    {
        $data = $request->validate([
            'post' => ['required', 'integer', 'exists:posts,id'],
        ]);

        $prefix = 'noticia-' . $data['post'] . '-';

        $files = collect(Storage::disk()->files('cards'))
            ->filter(fn (string $file) => str_starts_with(basename($file), $prefix));

        if ($files->isNotEmpty()) {
            Storage::disk()->delete($files->all());
        }

        return response()->json([
            'success' => true,
            'removed' => $files->count(),
        ]);
    }
}
