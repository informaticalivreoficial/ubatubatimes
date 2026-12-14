<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Reorganiza o Guia nos 7 pilares do ecossistema comercial, remapeia as
     * subcategorias/empresas existentes, cria subcategorias novas e cadastra
     * os planos iniciais (Gratuito, Destaque e Premium).
     *
     * Tudo via query builder e idempotente por slug: pode ser executado em
     * bancos com dados existentes (produção) ou vazios (testes/fresh).
     */
    public function up(): void
    {
        $now = now();

        $pillars = [
            'onde-comer' => [
                'title' => 'Onde comer',
                'icon' => 'fa-solid fa-utensils',
                'content' => 'Restaurantes, quiosques, bares, cafés, padarias e sabores de Ubatuba.',
            ],
            'onde-se-hospedar' => [
                'title' => 'Onde se hospedar',
                'icon' => 'fa-solid fa-bed',
                'content' => 'Hotéis, pousadas, hostels e campings para ficar bem em Ubatuba.',
            ],
            'passeios-e-turismo' => [
                'title' => 'Passeios e turismo',
                'icon' => 'fa-solid fa-map-location-dot',
                'content' => 'Escunas, lanchas, agências, atrações e experiências em Ubatuba.',
            ],
            'imoveis-para-temporada' => [
                'title' => 'Imóveis para temporada',
                'icon' => 'fa-solid fa-house-chimney',
                'content' => 'Casas, flats, imobiliárias e administração de aluguéis na temporada.',
            ],
            'comercio-e-servicos' => [
                'title' => 'Comércio e serviços',
                'icon' => 'fa-solid fa-store',
                'content' => 'Lojas, mercados, escolas e serviços do comércio local.',
            ],
            'esportes-e-atividades-nauticas' => [
                'title' => 'Esportes e atividades náuticas',
                'icon' => 'fa-solid fa-water',
                'content' => 'Surf, stand up paddle, academias, escolas e serviços náuticos.',
            ],
            'profissionais-e-prestadores-de-servicos' => [
                'title' => 'Profissionais e prestadores de serviços',
                'icon' => 'fa-solid fa-screwdriver-wrench',
                'content' => 'Autônomos e empresas para resolver tudo no seu dia a dia.',
            ],
        ];

        $pillarIds = [];

        foreach ($pillars as $slug => $pillar) {
            $existing = DB::table('cat_companies')->where('slug', $slug)->first();

            if ($existing) {
                // Mantém título/ícone/descrição dos pilares sempre atualizados.
                DB::table('cat_companies')->where('id', $existing->id)->update([
                    'title' => $pillar['title'],
                    'icon' => $pillar['icon'],
                    'content' => $existing->content ?: $pillar['content'],
                    'id_pai' => null,
                    'status' => 1,
                    'updated_at' => $now,
                ]);

                $pillarIds[$slug] = $existing->id;
            } else {
                $pillarIds[$slug] = DB::table('cat_companies')->insertGetId([
                    'id_pai' => null,
                    'title' => $pillar['title'],
                    'content' => $pillar['content'],
                    'slug' => $slug,
                    'tags' => null,
                    'icon' => $pillar['icon'],
                    'views' => 0,
                    'type' => 'company',
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Subcategorias existentes (por slug) => pilar de destino.
        $subcategoryMap = [
            'bandas' => 'passeios-e-turismo',
            'alimentos-e-bebidas-caseiras' => 'onde-comer',
            'artesanato-personalizados' => 'comercio-e-servicos',
            'autopecas' => 'comercio-e-servicos',
            'igrejas' => 'passeios-e-turismo',
            'aluguel-de-caminhoes' => 'comercio-e-servicos',
            'aluguel' => 'imoveis-para-temporada',
            'camping' => 'onde-se-hospedar',
            'hostel' => 'onde-se-hospedar',
            'passeios-de-escuna' => 'passeios-e-turismo',
            'passeios-de-lancha' => 'passeios-e-turismo',
            'servicos' => 'esportes-e-atividades-nauticas',
            'ar-condicionado' => 'profissionais-e-prestadores-de-servicos',
            'chaveiro' => 'profissionais-e-prestadores-de-servicos',
            'engenharia-arquitetura' => 'profissionais-e-prestadores-de-servicos',
            'escolas-e-cursos' => 'comercio-e-servicos',
            'imobiliarias' => 'imoveis-para-temporada',
            'informatica' => 'comercio-e-servicos',
            'quiosques' => 'onde-comer',
            'restaurantes' => 'onde-comer',
            'sorveterias' => 'onde-comer',
            'materiais-de-construcao' => 'comercio-e-servicos',
            'perfumaria-cosmeticos' => 'comercio-e-servicos',
            'motos' => 'comercio-e-servicos',
            'vestuario' => 'comercio-e-servicos',
            'surf-shop' => 'esportes-e-atividades-nauticas',
            'academias' => 'esportes-e-atividades-nauticas',
            'hoteis' => 'onde-se-hospedar',
            'pousadas' => 'onde-se-hospedar',
            'escritorios' => 'profissionais-e-prestadores-de-servicos',
            'fotos-e-videos' => 'profissionais-e-prestadores-de-servicos',
            'personal-training' => 'esportes-e-atividades-nauticas',
            'seguros' => 'profissionais-e-prestadores-de-servicos',
            'som-imagem' => 'profissionais-e-prestadores-de-servicos',
            'telefonia-internet' => 'profissionais-e-prestadores-de-servicos',
            'turismo' => 'passeios-e-turismo',
            'seguranca' => 'profissionais-e-prestadores-de-servicos',
            'auto-eletrica' => 'profissionais-e-prestadores-de-servicos',
            'utilidade-publica' => 'comercio-e-servicos',
            'auto-mecanica' => 'profissionais-e-prestadores-de-servicos',
            'marcenaria' => 'profissionais-e-prestadores-de-servicos',
            'limpeza-e-manutencao' => 'profissionais-e-prestadores-de-servicos',
            'supermercados' => 'comercio-e-servicos',
        ];

        foreach ($subcategoryMap as $subSlug => $pillarSlug) {
            $sub = DB::table('cat_companies')
                ->where('slug', $subSlug)
                ->whereNotNull('id_pai')
                ->first();

            if (! $sub) {
                continue;
            }

            $update = ['id_pai' => $pillarIds[$pillarSlug], 'updated_at' => $now];

            // Deixa o nome mais claro para quem procura serviços náuticos.
            if ($subSlug === 'servicos') {
                $update['title'] = 'Serviços Náuticos';
            }

            DB::table('cat_companies')->where('id', $sub->id)->update($update);
        }

        // Atualiza o category_id das empresas conforme a subcategoria delas.
        $companies = DB::table('companies')
            ->whereNotNull('sub_category_id')
            ->select('id', 'sub_category_id')
            ->get();

        foreach ($companies as $company) {
            $pillarId = DB::table('cat_companies')->where('id', $company->sub_category_id)->value('id_pai');

            if ($pillarId) {
                DB::table('companies')->where('id', $company->id)->update(['category_id' => $pillarId]);
            }
        }

        // Empresas que estavam diretamente nas antigas categorias raiz.
        $legacyTopMap = [
            'atracoes' => 'passeios-e-turismo',
            'comercio' => 'comercio-e-servicos',
            'diversos' => 'comercio-e-servicos',
            'hospedagem' => 'onde-se-hospedar',
            'nautica' => 'esportes-e-atividades-nauticas',
            'servicos-01' => 'profissionais-e-prestadores-de-servicos',
        ];

        $legacyIds = DB::table('cat_companies')
            ->whereNull('id_pai')
            ->whereIn('slug', array_keys($legacyTopMap))
            ->pluck('id', 'slug');

        foreach ($legacyTopMap as $legacySlug => $pillarSlug) {
            if (! isset($legacyIds[$legacySlug])) {
                continue;
            }

            DB::table('companies')
                ->where('category_id', $legacyIds[$legacySlug])
                ->whereNull('sub_category_id')
                ->update(['category_id' => $pillarIds[$pillarSlug]]);
        }

        // Desativa as antigas raízes (as empresas já foram movidas para os pilares).
        if ($legacyIds->isNotEmpty()) {
            DB::table('cat_companies')
                ->whereIn('id', $legacyIds->values()->all())
                ->update(['status' => 0, 'updated_at' => $now]);
        }

        // Novas subcategorias sugeridas para os pilares.
        $newSubcategories = [
            'onde-comer' => [
                'padarias-e-cafes' => 'Padarias e Cafés',
                'bares-e-pubs' => 'Bares e Pubs',
            ],
            'imoveis-para-temporada' => [
                'casas-e-flats-para-temporada' => 'Casas e Flats para Temporada',
                'administracao-de-temporada' => 'Administração de Temporada',
            ],
            'esportes-e-atividades-nauticas' => [
                'escolas-de-surf-e-stand-up' => 'Escolas de Surf e Stand Up',
                'mergulho-e-kitesurf' => 'Mergulho e Kitesurf',
            ],
        ];

        foreach ($newSubcategories as $pillarSlug => $subs) {
            foreach ($subs as $subSlug => $subTitle) {
                if (DB::table('cat_companies')->where('slug', $subSlug)->exists()) {
                    continue;
                }

                DB::table('cat_companies')->insert([
                    'id_pai' => $pillarIds[$pillarSlug],
                    'title' => $subTitle,
                    'content' => null,
                    'slug' => $subSlug,
                    'tags' => null,
                    'views' => 0,
                    'type' => 'company',
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Planos comerciais iniciais (editáveis no admin).
        $plans = [
            'gratuito' => [
                'name' => 'Gratuito',
                'description' => 'Cadastro básico para sua empresa aparecer no Guia de Ubatuba.',
                'price' => 0,
                'period' => 'free',
                'max_photos' => 3,
                'featured' => false,
                'verified' => false,
                'top_home' => false,
                'analytics' => false,
                'video' => false,
                'features' => [
                    'Perfil completo no Guia',
                    'Até 3 fotos',
                    'Botões de WhatsApp, telefone e rota',
                    'Aparece nas buscas e categorias',
                ],
                'sort_order' => 1,
            ],
            'destaque' => [
                'name' => 'Destaque',
                'description' => 'Mais visibilidade na sua categoria e selo de verificação.',
                'price' => 99,
                'period' => 'monthly',
                'max_photos' => 10,
                'featured' => true,
                'verified' => true,
                'top_home' => false,
                'analytics' => true,
                'video' => false,
                'features' => [
                    'Tudo do plano Gratuito',
                    'Selo Verificado',
                    'Prioridade na categoria e nas buscas',
                    'Até 10 fotos',
                    'Relatório de contatos',
                ],
                'sort_order' => 2,
            ],
            'premium' => [
                'name' => 'Premium',
                'description' => 'Máximo destaque no portal, na home do Guia e nas buscas.',
                'price' => 249,
                'period' => 'monthly',
                'max_photos' => 30,
                'featured' => true,
                'verified' => true,
                'top_home' => true,
                'analytics' => true,
                'video' => true,
                'features' => [
                    'Tudo do plano Destaque',
                    'Selo Premium',
                    'Destaque no topo do Guia e da home',
                    'Até 30 fotos',
                    'Vídeo de apresentação',
                    'Relatório de contatos',
                ],
                'sort_order' => 3,
            ],
        ];

        $planIds = [];

        foreach ($plans as $slug => $plan) {
            $existing = DB::table('company_plans')->where('slug', $slug)->first();

            if ($existing) {
                $planIds[$slug] = $existing->id;

                continue;
            }

            $planIds[$slug] = DB::table('company_plans')->insertGetId([
                'name' => $plan['name'],
                'slug' => $slug,
                'description' => $plan['description'],
                'price' => $plan['price'],
                'period' => $plan['period'],
                'max_photos' => $plan['max_photos'],
                'featured' => $plan['featured'],
                'verified' => $plan['verified'],
                'top_home' => $plan['top_home'],
                'analytics' => $plan['analytics'],
                'video' => $plan['video'],
                'features' => json_encode($plan['features'], JSON_UNESCAPED_UNICODE),
                'active' => 1,
                'sort_order' => $plan['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Empresas já cadastradas começam no plano Gratuito.
        if (isset($planIds['gratuito'])) {
            DB::table('companies')
                ->whereNull('company_plan_id')
                ->update(['company_plan_id' => $planIds['gratuito']]);
        }
    }

    public function down(): void
    {
        // Reestruturação de dados não é revertida automaticamente.
    }
};
