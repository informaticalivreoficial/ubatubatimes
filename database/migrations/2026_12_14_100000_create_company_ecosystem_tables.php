<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Estrutura do ecossistema comercial do Guia:
     * - company_plans: planos recorrentes para empresas (grátis/destaque/premium);
     * - companies: plano atual, validade, selo verificado, horário e vídeo;
     * - company_leads: cliques de contato (WhatsApp, telefone, rota...);
     * - cat_companies: ícone para os pilares do guia.
     */
    public function up(): void
    {
        Schema::create('company_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('period', 20)->default('monthly'); // free, monthly, yearly
            $table->unsignedInteger('max_photos')->default(3);
            $table->boolean('featured')->default(false);   // prioridade na categoria/busca
            $table->boolean('verified')->default(false);   // selo de verificação
            $table->boolean('top_home')->default(false);   // destaque no hub/home
            $table->boolean('analytics')->default(false);  // relatório de contatos
            $table->boolean('video')->default(false);      // vídeo de apresentação
            $table->json('features')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('company_plan_id')
                ->nullable()
                ->after('highlight')
                ->constrained('company_plans')
                ->nullOnDelete();
            $table->timestamp('plan_expires_at')->nullable()->after('company_plan_id');
            $table->boolean('verified')->default(false)->after('plan_expires_at');
            $table->string('opening_hours')->nullable()->after('information');
            $table->string('video_url')->nullable()->after('opening_hours');
        });

        Schema::create('company_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('type', 30); // whatsapp, phone, email, site, route, form, instagram...
            $table->string('source', 30)->nullable(); // empresa, categoria, busca, hub
            $table->timestamps();

            $table->index(['company_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        Schema::table('cat_companies', function (Blueprint $table) {
            $table->string('icon')->nullable()->after('tags');
        });
    }

    public function down(): void
    {
        Schema::table('cat_companies', function (Blueprint $table) {
            $table->dropColumn('icon');
        });

        Schema::dropIfExists('company_leads');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_plan_id');
            $table->dropColumn(['plan_expires_at', 'verified', 'opening_hours', 'video_url']);
        });

        Schema::dropIfExists('company_plans');
    }
};
