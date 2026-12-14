<?php

namespace App\Livewire\Dashboard\Companies;

use App\Models\CompanyPlan;
use Livewire\Component;

/**
 * Gestão dos planos recorrentes para empresas do Guia de Ubatuba
 * (Gratuito, Destaque, Premium...). Preços, benefícios e capacidades são
 * editáveis aqui e refletem direto no site e no cadastro de empresas.
 */
class CompanyPlanIndex extends Component
{
    public array $rows = [];

    public function mount(): void
    {
        $this->loadPlans();
    }

    public function createPlan(): void
    {
        $plan = CompanyPlan::create([
            'name' => 'Novo plano',
            'slug' => 'novo-plano-' . substr(uniqid(), -6),
            'description' => '',
            'price' => 0,
            'period' => 'monthly',
            'max_photos' => 3,
            'featured' => false,
            'verified' => false,
            'top_home' => false,
            'analytics' => false,
            'video' => false,
            'features' => [],
            'active' => true,
            'sort_order' => (int) CompanyPlan::max('sort_order') + 1,
        ]);

        $this->loadPlans();

        $this->dispatch('swal:success', [
            'title' => 'Plano criado!',
            'text' => 'Edite os dados do novo plano e clique em salvar.',
            'timer' => 2500,
            'showConfirmButton' => false,
        ]);
    }

    public function save(): void
    {
        $this->validate([
            'rows.*.name' => 'required|string|max:255',
            'rows.*.description' => 'nullable|string|max:500',
            'rows.*.price' => 'required|numeric|min:0|max:99999',
            'rows.*.period' => 'required|in:free,monthly,yearly',
            'rows.*.max_photos' => 'required|integer|min:1|max:200',
            'rows.*.featured' => 'boolean',
            'rows.*.verified' => 'boolean',
            'rows.*.top_home' => 'boolean',
            'rows.*.analytics' => 'boolean',
            'rows.*.video' => 'boolean',
            'rows.*.active' => 'boolean',
            'rows.*.sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        foreach ($this->rows as $row) {
            $plan = CompanyPlan::find($row['id']);

            if (! $plan) {
                continue;
            }

            $features = collect(preg_split('/\r\n|\r|\n/', (string) ($row['features_text'] ?? '')))
                ->map(fn ($line) => trim($line))
                ->filter()
                ->values()
                ->all();

            $plan->update([
                'name' => trim($row['name']),
                'description' => trim((string) ($row['description'] ?? '')) ?: null,
                'price' => $row['price'],
                'period' => $row['period'],
                'max_photos' => (int) $row['max_photos'],
                'featured' => (bool) ($row['featured'] ?? false),
                'verified' => (bool) ($row['verified'] ?? false),
                'top_home' => (bool) ($row['top_home'] ?? false),
                'analytics' => (bool) ($row['analytics'] ?? false),
                'video' => (bool) ($row['video'] ?? false),
                'features' => $features,
                'active' => (bool) ($row['active'] ?? false),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ]);
        }

        cache()->forget('company_free_plan');

        $this->loadPlans();

        $this->dispatch('swal:success', [
            'title' => 'Planos atualizados!',
            'text' => 'As alterações já estão valendo no Guia e no site.',
            'timer' => 2500,
            'showConfirmButton' => false,
        ]);
    }

    private function loadPlans(): void
    {
        $this->rows = CompanyPlan::query()
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get()
            ->map(fn (CompanyPlan $plan): array => [
                'id' => $plan->id,
                'name' => $plan->name,
                'description' => (string) ($plan->description ?? ''),
                'price' => (string) $plan->price,
                'period' => $plan->period ?? 'monthly',
                'max_photos' => (int) $plan->max_photos,
                'featured' => (bool) $plan->featured,
                'verified' => (bool) $plan->verified,
                'top_home' => (bool) $plan->top_home,
                'analytics' => (bool) $plan->analytics,
                'video' => (bool) $plan->video,
                'features_text' => implode("\n", $plan->features_list),
                'active' => (bool) $plan->active,
                'sort_order' => (int) $plan->sort_order,
            ])
            ->all();
    }

    public function render()
    {
        return view('livewire.dashboard.companies.company-plan-index', [
            'title' => 'Planos do Guia',
        ]);
    }
}
