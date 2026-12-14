<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campos usados pela página pública "Anuncie" (mídia kit):
     * - plans: oferta comercial com preço e descrição editáveis no painel;
     * - config: seguidores das redes que não têm API oficial no projeto
     *   (YouTube, TikTok e X). Instagram e Facebook vêm da Meta Graph API.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('description')->nullable()->after('height');
            $table->decimal('price', 10, 2)->nullable()->after('description');
            $table->boolean('highlight')->default(false)->after('price');
            $table->unsignedInteger('sort_order')->default(0)->after('highlight');
        });

        Schema::table('config', function (Blueprint $table) {
            $table->unsignedInteger('social_youtube_followers')->nullable()->after('linkedin');
            $table->unsignedInteger('social_tiktok_followers')->nullable()->after('social_youtube_followers');
            $table->unsignedInteger('social_x_followers')->nullable()->after('social_tiktok_followers');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['description', 'price', 'highlight', 'sort_order']);
        });

        Schema::table('config', function (Blueprint $table) {
            $table->dropColumn([
                'social_youtube_followers',
                'social_tiktok_followers',
                'social_x_followers',
            ]);
        });
    }
};
