<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Company extends Model implements AuthenticatableContract
{
    use HasFactory, Notifiable, AuthenticatableTrait;

    protected $table = 'companies';

    protected $fillable = [
        'uuid',
        'api_token',

        'client',
        'category_id',
        'sub_category_id',
        
        'guia',
        'content',
        'url',
        'slug',
        'first_year',
        'metatags',
        'maps',
        'logo',
        'metaimg',
        'caption_img_cover',
        'highlight',
        'company_plan_id',
        'plan_expires_at',
        'verified',
        'opening_hours',
        'video_url',

        'magic_token',
        'magic_token_expires_at',
        'responsable_name',
        'responsable_email',
        'responsable_cpf',
        'social_name',
        'alias_name',
        'document_company',
        'document_company_secondary',
        'information',
        'status',
        //Redes Sociais
        'facebook', 'twitter', 'instagram', 'linkedin',
        //contact 
        'phone', 'cell_phone', 'whatsapp', 'telegram', 'email', 'additional_email',
        //Address      
        'zipcode', 'street', 'number', 'complement', 'neighborhood', 'state', 'city',
    ];

    protected $casts = [
        'status' => 'boolean',
        'client' => 'boolean',
        'guia' => 'boolean',
        'magic_token_expires_at' => 'datetime',
        'highlight' => 'boolean',
        'plan_expires_at' => 'datetime',
        'verified' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();        
    }

    protected static function booted()
    {
        static::saving(function ($company) {
            $company->setSlug();
        });

        static::creating(function ($company) {
            $company->uuid      = Str::uuid();
            $company->api_token = Str::random(64);
        });

        static::deleting(function ($company) {
            // Deleta a pasta inteira com todas as imagens
            Storage::disk()->deleteDirectory("company/{$company->id}");

            // Deleta os registros do banco
            $company->images()->delete();
        });
    }

    // Gera novo token manualmente se precisar
    public function regenerateToken(): string
    {
        $token = Str::random(64);
        $this->update(['api_token' => $token]);
        return $token;
    }

    /**
     * Scopes
    */
    public function scopeAvailable($query)
    {
        return $query->where('status', 1);
    }

    public function scopeUnavailable($query)
    {
        return $query->where('status', 0);
    }

    /**
     * Busca livre em nome, descrição, bairro, cidade e responsável.
     */
    public function scopeSearch($query, string $term)
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        $like = '%' . $term . '%';

        return $query->where(function ($sub) use ($like) {
            $sub->where('alias_name', 'like', $like)
                ->orWhere('social_name', 'like', $like)
                ->orWhere('content', 'like', $like)
                ->orWhere('neighborhood', 'like', $like)
                ->orWhere('city', 'like', $like)
                ->orWhere('metatags', 'like', $like)
                ->orWhere('responsable_name', 'like', $like);
        });
    }

    /**
     * Empresas com prioridade (plano com destaque, flag manual ou cliente).
     * Considera a validade do plano: plano vencido não dá destaque.
     */
    public function scopeFeatured($query)
    {
        return $query->where(function ($sub) {
            $sub->where('highlight', true)
                ->orWhere(function ($q) {
                    $q->whereHas('companyPlan', fn ($plan) => $plan->where('featured', true)->where('active', true))
                        ->where(function ($expiry) {
                            $expiry->whereNull('plan_expires_at')
                                ->orWhere('plan_expires_at', '>=', now());
                        });
                })
                ->orWhere('client', true);
        });
    }

    /**
     * Empresas com plano de topo do hub/home (validade respeitada).
     */
    public function scopeTopHome($query)
    {
        return $query->whereHas('companyPlan', function ($plan) {
            $plan->where('top_home', true)->where('active', true);
        })->where(function ($expiry) {
            $expiry->whereNull('plan_expires_at')
                ->orWhere('plan_expires_at', '>=', now());
        });
    }

    /**
     * Ordena por relevância comercial: topo do hub > destaque > cliente > views.
     * Requer o join com company_plans (ver scopeRankingJoin).
     */
    public function scopeOrderByCommercialRelevance($query)
    {
        return $query->orderByRaw(
            "CASE
                WHEN companies.plan_expires_at IS NOT NULL AND companies.plan_expires_at < ? THEN 0
                WHEN COALESCE(company_plans.top_home, 0) = 1 THEN 4
                WHEN COALESCE(company_plans.featured, 0) = 1 THEN 3
                WHEN companies.highlight = 1 THEN 2
                WHEN companies.client = 1 THEN 1
                ELSE 0
            END DESC",
            [now()]
        )->orderByDesc('companies.views');
    }

    public function scopeWithPlanRanking($query)
    {
        return $query->leftJoin('company_plans', 'company_plans.id', '=', 'companies.company_plan_id')
            ->select('companies.*');
    }

    /**
     * Relationships
    */ 
    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function ads()
    {
        return $this->hasMany(Ad::class);
    }

    public function contracts()
    {
        return $this->hasMany(AdContract::class);
    }
    
    public function categoriaObject()
    {
        return $this->belongsTo(CatCompany::class, 'category_id');
    }

    public function companyPlan()
    {
        return $this->belongsTo(CompanyPlan::class, 'company_plan_id');
    }

    public function leads()
    {
        return $this->hasMany(CompanyLead::class, 'company_id');
    }

    public function subcategoriaObject()
    {
        return $this->belongsTo(CatCompany::class, 'sub_category_id');
    }

    public function images()
    {
        return $this->hasMany(CompanyGb::class, 'company', 'id')
                    ->orderBy('order_img', 'ASC')
                    ->orderBy('cover', 'DESC'); // cover primeiro (1 antes de 0)
    }

    public function hasImagesWithoutWatermark()
    {
        return $this->images->where('watermark', false)->isNotEmpty();
    }

    /**
     * Accerssors and Mutators
    */
    public function getlogo()
    {
        // Sem HEAD no R2: em listagens com dezenas de empresas a checagem de
        // existência via rede estourava o tempo de execução do PHP-FPM.
        if (empty($this->logo)) {
            return asset('theme/images/image.jpg');
        }

        return Storage::url($this->logo);
    }

    public function getmetaimg()
    {
        if (empty($this->metaimg)) {
            return url(asset('theme/images/image.jpg'));
        }

        return Storage::url($this->metaimg);
    }

    public function logoPathForPdf(): string
    {
        if ($this->logo && Storage::disk()->exists($this->logo)) {
            // PDF (DomPDF) precisa de um arquivo local: baixa do disco (local ou R2) para temp
            $tmpPath = storage_path('app/tmp/' . md5($this->logo) . '-' . basename($this->logo));

            if (!is_dir(dirname($tmpPath))) {
                mkdir(dirname($tmpPath), 0755, true);
            }

            if (!file_exists($tmpPath)) {
                file_put_contents($tmpPath, Storage::disk()->get($this->logo));
            }

            return $tmpPath;
        }

        return public_path('theme/images/image.jpg');
    }

    public function getMetatagsArrayAttribute()
    {
        return $this->metatags
            ? array_map('trim', explode(',', $this->metatags))
            : [];
    }

    public function setZipcodeAttribute($value)
    {
        $this->attributes['zipcode'] = (!empty($value) ? $this->clearField($value) : null);
    }

    public function getZipcodeAttribute($value)
    {
        if (empty($value)) {
            return null;
        }

        return substr($value, 0, 5) . '-' . substr($value, 5, 3);
    }

    public function setDocumentCompanyAttribute($value)
    {
        $this->attributes['document_company'] = (!empty($value) ? $this->clearField($value) : null);
    }

    public function getDocumentCompanyAttribute($value)
    {
        if (empty($value)) {
            return null;
        }

        return substr($value, 0, 2) . '.' . substr($value, 2, 3) . '.' . substr($value, 5, 3) .
            '/' . substr($value, 8, 4) . '-' . substr($value, 12, 2);
    }

    public function setCellPhoneAttribute($value)
    {
        $this->attributes['cell_phone'] = (!empty($value) ? $this->clearField($value) : null);
    }
    
    public function getCellPhoneAttribute($value)
    {
        if (empty($value)) {
            return null;
        }
        return  
            substr($value, 0, 0) . '(' .
            substr($value, 0, 2) . ') ' .
            substr($value, 2, 5) . '-' .
            substr($value, 7, 4) ;
    }

    public function setPhoneAttribute($value)
    {
        $this->attributes['phone'] = (!empty($value) ? $this->clearField($value) : null);
    }

    public function getPhoneAttribute($value)
    {
        if (empty($value)) {
            return null;
        }
        return  
            substr($value, 0, 0) . '(' .
            substr($value, 0, 2) . ') ' .
            substr($value, 2, 5) . '-' .
            substr($value, 7, 4) ;
    }

    public function setWhatsappAttribute($value)
    {
        $this->attributes['whatsapp'] = (!empty($value) ? $this->clearField($value) : null);
    }

    public function getWhatsappAttribute($value)
    {
        if (empty($value)) {
            return null;
        }
        return  
            substr($value, 0, 0) . '(' .
            substr($value, 0, 2) . ') ' .
            substr($value, 2, 5) . '-' .
            substr($value, 7, 4) ;
    }

    public function generateMagicToken(): string
    {
        $token = \Illuminate\Support\Str::random(64);

        $this->update([
            'magic_token'            => $token,
            'magic_token_expires_at' => now()->addMinutes(15),
        ]);

        return $token;
    }

    public function isMagicTokenValid(string $token): bool
    {
        return $this->magic_token === $token
            && $this->magic_token_expires_at
            && $this->magic_token_expires_at->isFuture();
    }

    public function clearMagicToken(): void
    {
        $this->update([
            'magic_token' => null,
            'magic_token_expires_at' => null,
        ]);
    }

    public function setSlug()
    {
        if (!empty($this->alias_name)) {
    
            $baseSlug = Str::slug($this->alias_name);
            $slug = $baseSlug;
            $count = 1;
    
            while (
                Company::where('slug', $slug)
                    ->where('id', '!=', $this->id)
                    ->exists()
            ) {
                $slug = $baseSlug . '-' . str_pad($count, 2, '0', STR_PAD_LEFT);
                $count++;
            }
    
            $this->attributes['slug'] = $slug;
        }
    }

    private function convertStringToDate(?string $param)
    {
        if (empty($param)) {
            return null;
        }
        list($day, $month, $year) = explode('/', $param);
        return (new \DateTime($year . '-' . $month . '-' . $day))->format('Y-m-d');
    }
    
    private function clearField(?string $param)
    {
        if (empty($param)) {
            return null;
        }
        return str_replace(['.', '-', '/', '(', ')', ' '], '', $param);
    }

    /**
     * Plano efetivo da empresa: considera a validade (plano vencido cai para o
     * plano gratuito).
     */
    public function effectivePlan(): ?CompanyPlan
    {
        $plan = $this->relationLoaded('companyPlan')
            ? $this->getRelation('companyPlan')
            : $this->companyPlan;

        if ($plan && $plan->exists) {
            $expired = $this->plan_expires_at && $this->plan_expires_at->isPast()
                && ! $plan->isFree();

            if (! $expired) {
                return $plan;
            }
        }

        return self::freePlan();
    }

    public static function freePlan(): ?CompanyPlan
    {
        return \Illuminate\Support\Facades\Cache::remember(
            'company_free_plan',
            300,
            fn () => CompanyPlan::where('period', 'free')->orderBy('sort_order')->first()
                ?? CompanyPlan::where('price', 0)->orderBy('sort_order')->first()
        );
    }

    public function hasActivePaidPlan(): bool
    {
        $plan = $this->effectivePlan();

        return $plan !== null && ! $plan->isFree();
    }

    public function planLabel(): string
    {
        return $this->effectivePlan()?->name ?? 'Gratuito';
    }

    public function isFeatured(): bool
    {
        if ($this->highlight || $this->client) {
            return true;
        }

        $plan = $this->effectivePlan();

        return $plan !== null && ! $plan->isFree() && $plan->featured;
    }

    public function isTopHome(): bool
    {
        $plan = $this->effectivePlan();

        return $plan !== null && ! $plan->isFree() && $plan->top_home;
    }

    public function isVerified(): bool
    {
        if ($this->verified) {
            return true;
        }

        $plan = $this->effectivePlan();

        return $plan !== null && ! $plan->isFree() && $plan->verified;
    }

    public function planExpiresAtLabel(): ?string
    {
        return $this->plan_expires_at?->format('d/m/Y');
    }

    /**
     * Número bruto (somente dígitos) de um telefone/WhatsApp.
     */
    public function digits(string $field): string
    {
        $raw = $this->attributes[$field] ?? '';

        return preg_replace('/\D/', '', (string) $raw);
    }

    public function whatsappNumber(): ?string
    {
        $digits = $this->digits('whatsapp') ?: $this->digits('cell_phone') ?: $this->digits('phone');

        return $digits !== '' ? $digits : null;
    }

    public function whatsappLink(): ?string
    {
        $number = $this->whatsappNumber();

        if (! $number) {
            return null;
        }

        if (! str_starts_with($number, '55')) {
            $number = '55' . $number;
        }

        $text = 'Olá! Vi a empresa ' . ($this->alias_name ?: '') . ' no Guia de Ubatuba e gostaria de mais informações.';

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }

    public function phoneLink(): ?string
    {
        $digits = $this->digits('phone') ?: $this->digits('cell_phone');

        if ($digits === '') {
            return null;
        }

        return 'tel:+55' . $digits;
    }

    public function addressLine(): string
    {
        $parts = array_filter([
            trim(($this->street ?? '') . ' ' . ($this->number ?? '')),
            $this->complement,
            $this->neighborhood,
            $this->city,
        ], fn ($part) => trim((string) $part) !== '');

        return implode(', ', $parts);
    }

    /**
     * Normaliza um link social (aceita URL, domínio ou @perfil do Instagram).
     */
    public function socialUrl(string $field): ?string
    {
        $value = trim((string) ($this->{$field} ?? ''));

        if ($value === '') {
            return null;
        }

        if (str_starts_with($value, '//')) {
            return 'https:' . $value;
        }

        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }

        if (str_starts_with($value, '@')) {
            return $field === 'instagram'
                ? 'https://instagram.com/' . ltrim($value, '@')
                : null;
        }

        if (str_contains($value, '.') && ! str_contains($value, ' ')) {
            return 'https://' . $value;
        }

        return null;
    }

    public function mapsRouteUrl(): string
    {
        $query = $this->addressLine() ?: (($this->alias_name ?? '') . ', Ubatuba - SP');

        if (! str_contains(strtolower($query), 'ubatuba')) {
            $query .= ', Ubatuba - SP';
        }

        return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($query);
    }
}
