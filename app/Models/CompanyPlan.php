<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Plano comercial recorrente para empresas do Guia de Ubatuba.
 *
 * Diferente de Plan (formatos de banner), aqui as capacidades definem o que a
 * empresa ganha no guia: destaque na categoria, selo verificado, topo do hub,
 * limite de fotos, vídeo e relatório de contatos.
 */
class CompanyPlan extends Model
{
    use HasFactory;

    protected $table = 'company_plans';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'period',
        'max_photos',
        'featured',
        'verified',
        'top_home',
        'analytics',
        'video',
        'features',
        'active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'max_photos' => 'integer',
        'featured' => 'boolean',
        'verified' => 'boolean',
        'top_home' => 'boolean',
        'analytics' => 'boolean',
        'video' => 'boolean',
        'features' => 'array',
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted()
    {
        static::saving(function (CompanyPlan $plan) {
            if (empty($plan->slug) && ! empty($plan->name)) {
                $base = Str::slug($plan->name);
                $slug = $base;
                $count = 1;

                while (self::where('slug', $slug)->where('id', '!=', $plan->id)->exists()) {
                    $slug = $base . '-' . $count++;
                }

                $plan->slug = $slug;
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function companies()
    {
        return $this->hasMany(Company::class, 'company_plan_id');
    }

    public function isFree(): bool
    {
        return $this->period === 'free' || (float) $this->price <= 0;
    }

    public function getFeaturesListAttribute(): array
    {
        $features = $this->features;

        if (is_string($features)) {
            $features = json_decode($features, true) ?: [];
        }

        if (is_array($features) && ! empty($features)) {
            return array_values(array_filter(array_map('trim', $features)));
        }

        return [];
    }

    public function getPriceLabelAttribute(): string
    {
        if ($this->isFree()) {
            return 'Grátis';
        }

        $value = 'R$ ' . number_format((float) $this->price, 0, ',', '.');

        return $this->period === 'yearly' ? $value . '/ano' : $value . '/mês';
    }

    public function getPeriodLabelAttribute(): string
    {
        return match ($this->period) {
            'free' => 'Gratuito',
            'yearly' => 'Anual',
            default => 'Mensal',
        };
    }
}
