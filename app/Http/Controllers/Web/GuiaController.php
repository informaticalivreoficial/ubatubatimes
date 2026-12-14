<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CatCompany;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\CompanyLead;
use App\Models\CompanyPlan;
use App\Models\Config;
use App\Services\PlanPaymentService;
use App\Support\Seo;
use Illuminate\Http\Request;

class GuiaController extends Controller
{
    protected $seo, $config;

    /**
     * Antigas categorias raiz do guia => novos pilares (redirect 301 para
     * preservar links indexados).
     */
    private const LEGACY_CATEGORY_REDIRECTS = [
        'atracoes' => 'passeios-e-turismo',
        'comercio' => 'comercio-e-servicos',
        'diversos' => 'comercio-e-servicos',
        'hospedagem' => 'onde-se-hospedar',
        'nautica' => 'esportes-e-atividades-nauticas',
        'servicos-01' => 'profissionais-e-prestadores-de-servicos',
    ];

    public function __construct()
    {
        $this->seo = new Seo();
        $this->config = Config::where('id', 1)->first();
    }

    /**
     * Hub do ecossistema comercial: 7 pilares, destaques e CTAs de captação.
     */
    public function guiaUbatuba()
    {
        $pillars = CatCompany::query()
            ->whereNull('id_pai')
            ->active()
            ->withCount(['companies as companies_count' => fn ($query) => $query->available()])
            ->orderBy('id')
            ->get();

        $eager = ['images', 'categoriaObject:id,slug,title', 'subcategoriaObject:id,slug,title', 'companyPlan'];

        $topHome = Company::query()
            ->withPlanRanking()
            ->with($eager)
            ->available()
            ->topHome()
            ->orderBy('companies.highlight', 'desc')
            ->orderByDesc('companies.views')
            ->limit(6)
            ->get();

        $featured = Company::query()
            ->withPlanRanking()
            ->with($eager)
            ->available()
            ->featured()
            ->orderByCommercialRelevance()
            ->limit(12)
            ->get();

        $latest = Company::query()
            ->with($eager)
            ->available()
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $plans = CompanyPlan::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get();

        $head = $this->seo->render(
            'Guia de Ubatuba - Onde comer, se hospedar, passear e comprar',
            'Ecossistema comercial de Ubatuba: onde comer, onde se hospedar, passeios e turismo, imóveis para temporada, comércio e serviços, esportes náuticos e profissionais.',
            route('web.guiaUbatuba'),
            url(asset('frontend/assets/images/site-guia.png'))
        );

        return view('web.guia.index', [
            'head' => $head,
            'pillars' => $pillars,
            'topHome' => $topHome,
            'featured' => $featured,
            'latest' => $latest,
            'plans' => $plans,
        ]);
    }

    /**
     * Busca global do guia (nome, bairro, descrição, categoria).
     */
    public function buscar(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        $categorySlug = trim((string) $request->query('categoria', ''));

        $pillars = CatCompany::query()
            ->whereNull('id_pai')
            ->active()
            ->orderBy('id')
            ->get();

        $selectedCategory = null;

        $query = Company::query()
            ->withPlanRanking()
            ->with(['images', 'categoriaObject:id,slug,title', 'subcategoriaObject:id,slug,title', 'companyPlan'])
            ->available();

        if ($term !== '') {
            $query->search($term);
        }

        if ($categorySlug !== '') {
            $selectedCategory = CatCompany::query()
                ->where('slug', $categorySlug)
                ->active()
                ->first();

            if ($selectedCategory) {
                if ($selectedCategory->id_pai === null) {
                    $query->where('companies.category_id', $selectedCategory->id);
                } else {
                    $query->where('companies.sub_category_id', $selectedCategory->id);
                }
            }
        }

        $companies = $query
            ->orderByCommercialRelevance()
            ->paginate(12)
            ->withQueryString();

        $head = $this->seo->render(
            ($term !== '' ? "Busca: {$term} - " : '') . 'Guia de Ubatuba',
            'Encontre empresas, serviços e lugares em Ubatuba.',
            route('web.guiaBuscar', array_filter(['q' => $term, 'categoria' => $categorySlug])),
            url(asset('frontend/assets/images/site-guia.png'))
        );

        return view('web.guia.busca', [
            'head' => $head,
            'term' => $term,
            'categorySlug' => $categorySlug,
            'selectedCategory' => $selectedCategory,
            'pillars' => $pillars,
            'companies' => $companies,
        ]);
    }

    public function guiaEmpresa($slug)
    {
        $empresa = Company::query()
            ->with([
                'categoriaObject:id,slug,title,id_pai',
                'subcategoriaObject:id,slug,title',
                'companyPlan',
                'images',
            ])
            ->where('slug', $slug)
            ->available()
            ->firstOrFail();

        $empresasRelacionadas = Company::query()
            ->withPlanRanking()
            ->with(['images', 'categoriaObject:id,slug,title', 'subcategoriaObject:id,slug,title', 'companyPlan'])
            ->where('companies.id', '!=', $empresa->id)
            ->where('companies.category_id', $empresa->category_id)
            ->available()
            ->orderByCommercialRelevance()
            ->limit(8)
            ->get();

        // Incrementa views
        $empresa->increment('views');

        $description = trim(preg_replace('/\s+/', ' ', strip_tags((string) $empresa->content)));

        $head = $this->seo->render(
            ($empresa->alias_name ?? $this->config->app_name) . ' - Guia de Ubatuba',
            $description !== '' ? mb_substr($description, 0, 155) : 'Guia comercial de Ubatuba',
            route('web.guiaEmpresa', ['slug' => $empresa->slug]),
            $empresa->getMetaImg() ?? url(asset('frontend/assets/images/site-guia.png'))
        );

        return view('web.guia.empresa', [
            'head' => $head,
            'empresa' => $empresa,
            'empresas' => $empresasRelacionadas,
        ]);
    }

    public function guiaCategoria($slug)
    {
        $categoria = CatCompany::where('slug', $slug)->active()->first();

        if (! $categoria && isset(self::LEGACY_CATEGORY_REDIRECTS[$slug])) {
            return redirect()->route('web.guiaCategoria', self::LEGACY_CATEGORY_REDIRECTS[$slug], 301);
        }

        abort_if(! $categoria, 404);

        $head = $this->seo->render(
            'Anúncios - ' . ($categoria->title ?? $this->config->app_name),
            strip_tags((string) $categoria->content) ?: 'Guia comercial de Ubatuba',
            route('web.guiaCategoria', ['slug' => $categoria->slug]),
            url(asset('frontend/assets/images/site-guia.png'))
        );

        return view('web.guia.categoria', [
            'head' => $head,
            'categoria' => $categoria,
        ]);
    }

    public function guiaSubCategoria($slug)
    {
        $subcategoria = CatCompany::with('parent')
            ->where('slug', $slug)
            ->active()
            ->firstOrFail();

        $empresas = Company::query()
            ->withPlanRanking()
            ->with(['images', 'categoriaObject:id,slug,title', 'subcategoriaObject:id,slug,title', 'companyPlan'])
            ->available()
            ->where('companies.sub_category_id', $subcategoria->id)
            ->orderByCommercialRelevance()
            ->paginate(12);

        $head = $this->seo->render(
            'Anúncios - ' . ($subcategoria->title ?? $this->config->app_name),
            strip_tags((string) $subcategoria->content) ?: 'Guia comercial de Ubatuba',
            route('web.guiaSubCategoria', $subcategoria->slug),
            asset('frontend/assets/images/site-guia.png')
        );

        return view('web.guia.subcategoria', [
            'head' => $head,
            'subcategoria' => $subcategoria,
            'empresas' => $empresas,
        ]);
    }

    /**
     * Página pública de planos para empresas.
     */
    public function planos()
    {
        $plans = CompanyPlan::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get();

        $head = $this->seo->render(
            'Planos para empresas - Guia de Ubatuba',
            'Cadastre sua empresa gratuitamente ou destaque-se com os planos Destaque e Premium do Guia de Ubatuba.',
            route('web.guiaPlanos'),
            url(asset('frontend/assets/images/site-guia.png'))
        );

        return view('web.guia.planos', [
            'head' => $head,
            'plans' => $plans,
            'whatsappLink' => $this->commercialWhatsappLink(),
        ]);
    }

    /**
     * Checkout de um plano pago (PIX via PagBank).
     */
    public function contratarPlano($slug)
    {
        $plan = CompanyPlan::query()
            ->where('slug', $slug)
            ->active()
            ->firstOrFail();

        if ($plan->isFree()) {
            return redirect()->route('web.guiaCadastrarEmpresa');
        }

        $prefillCompany = null;

        if (request()->filled('empresa')) {
            $prefillCompany = Company::query()
                ->where('slug', request()->query('empresa'))
                ->available()
                ->first();
        }

        $head = $this->seo->render(
            'Contratar plano ' . $plan->name . ' - Guia de Ubatuba',
            'Ative o plano ' . $plan->name . ' para sua empresa no Guia de Ubatuba com pagamento via PIX.',
            route('web.guiaContratarPlano', ['slug' => $plan->slug]),
            url(asset('frontend/assets/images/site-guia.png'))
        );

        return view('web.guia.contratar-plano', [
            'head' => $head,
            'plan' => $plan,
            'prefillCompany' => $prefillCompany,
        ]);
    }

    /**
     * Página pública de pagamento PIX de uma fatura de plano (acesso pelo token).
     */
    public function pagamentoPlano($token, PlanPaymentService $payments)
    {
        $invoice = Invoice::query()
            ->with(['company', 'companyPlan'])
            ->where('public_token', $token)
            ->firstOrFail();

        if ($invoice->status === 'pending' && $invoice->expires_at && $invoice->expires_at->isPast()) {
            $payments->expirePending($invoice);
            $invoice->refresh()->load(['company', 'companyPlan']);
        }

        $head = $this->seo->render(
            'Pagamento do plano ' . ($invoice->companyPlan?->name ?? '') . ' - Guia de Ubatuba',
            'Finalize o pagamento via PIX para ativar o plano da sua empresa.',
            route('web.guiaPagamento', ['token' => $token]),
            url(asset('frontend/assets/images/site-guia.png'))
        );

        return view('web.guia.pagamento', [
            'head' => $head,
            'invoice' => $invoice,
        ]);
    }

    /**
     * Status da fatura (usado pelo polling da página de pagamento).
     */
    public function pagamentoPlanoStatus($token, PlanPaymentService $payments)
    {
        $invoice = Invoice::query()
            ->where('public_token', $token)
            ->firstOrFail();

        if ($invoice->status === 'pending' && $invoice->expires_at && $invoice->expires_at->isPast()) {
            $payments->expirePending($invoice);
            $invoice->refresh();
        }

        return response()->json([
            'status' => $invoice->status,
            'paid' => $invoice->isPaid(),
        ]);
    }

    /**
     * Página com o formulário público de cadastro gratuito.
     */
    public function cadastrarEmpresa()
    {
        $pillars = CatCompany::query()
            ->whereNull('id_pai')
            ->active()
            ->with(['children' => fn ($query) => $query->active()->orderByRaw('LOWER(title)')])
            ->orderBy('id')
            ->get();

        $head = $this->seo->render(
            'Cadastre sua empresa grátis - Guia de Ubatuba',
            'Coloque sua empresa no Guia de Ubatuba gratuitamente e comece a receber contatos.',
            route('web.guiaCadastrarEmpresa'),
            url(asset('frontend/assets/images/site-guia.png'))
        );

        return view('web.guia.cadastrar-empresa', [
            'head' => $head,
            'pillars' => $pillars,
        ]);
    }

    /**
     * Registra o clique de contato como lead e redireciona para o destino.
     * Nunca aceita URL arbitrária: o destino vem sempre do cadastro da empresa.
     */
    public function contato(string $slug, string $type)
    {
        $empresa = Company::query()
            ->where('slug', $slug)
            ->available()
            ->firstOrFail();

        $allowed = [
            'whatsapp', 'phone', 'email', 'site', 'route', 'form',
            'instagram', 'facebook', 'linkedin', 'twitter',
        ];

        abort_if(! in_array($type, $allowed, true), 404);

        $source = (string) request()->query('src', 'empresa');
        $source = in_array($source, ['empresa', 'categoria', 'subcategoria', 'busca', 'hub'], true)
            ? $source
            : 'empresa';

        CompanyLead::create([
            'company_id' => $empresa->id,
            'type' => $type,
            'source' => $source,
        ]);

        $companyUrl = route('web.guiaEmpresa', ['slug' => $empresa->slug]);

        if ($type === 'form') {
            return redirect()->to($companyUrl . '#contato');
        }

        $target = match ($type) {
            'whatsapp' => $empresa->whatsappLink(),
            'phone' => $empresa->phoneLink(),
            'email' => $empresa->email ? 'mailto:' . $empresa->email : null,
            'site' => $this->normalizeUrl($empresa->url),
            'route' => $empresa->mapsRouteUrl(),
            'instagram' => $empresa->socialUrl('instagram'),
            'facebook' => $empresa->socialUrl('facebook'),
            'linkedin' => $empresa->socialUrl('linkedin'),
            'twitter' => $empresa->socialUrl('twitter'),
            default => null,
        };

        if (! $target) {
            return redirect()->to($companyUrl);
        }

        return redirect()->away($target);
    }

    private function normalizeUrl(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (str_starts_with($value, '//')) {
            return 'https:' . $value;
        }

        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }

        // Domínio sem protocolo vira https://; texto livre não é link seguro.
        if (str_contains($value, '.') && ! str_contains($value, ' ')) {
            return 'https://' . $value;
        }

        return null;
    }

    private function commercialWhatsappLink(): ?string
    {
        if (! $this->config || empty($this->config->whatsapp)) {
            return null;
        }

        $number = preg_replace('/\D/', '', (string) $this->config->whatsapp);

        if ($number === '') {
            return null;
        }

        if (! str_starts_with($number, '55')) {
            $number = '55' . $number;
        }

        return 'https://wa.me/' . $number . '?text=' . rawurlencode('Olá! Quero saber mais sobre os planos para empresas no Guia de Ubatuba.');
    }
}
