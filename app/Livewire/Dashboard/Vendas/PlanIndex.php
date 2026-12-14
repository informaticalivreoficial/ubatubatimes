<?php

namespace App\Livewire\Dashboard\Vendas;

use App\Models\Plan;
use Livewire\Component;

/**
 * Edição dos formatos de anúncio exibidos na página pública "Anuncie".
 * Preço e descrição são preenchidos aqui; a página mostra "Sob consulta"
 * quando o preço está vazio.
 */
class PlanIndex extends Component
{
    public array $rows = [];

    public function mount(): void
    {
        $this->loadPlans();
    }

    public function save(): void
    {
        $this->validate([
            'rows.*.description' => 'nullable|string|max:255',
            'rows.*.price' => 'nullable|numeric|min:0|max:999999',
            'rows.*.sort_order' => 'nullable|integer|min:0|max:999',
            'rows.*.highlight' => 'boolean',
            'rows.*.active' => 'boolean',
        ]);

        foreach ($this->rows as $row) {
            Plan::whereKey($row['id'])->update([
                'description' => trim((string) ($row['description'] ?? '')) ?: null,
                'price' => ($row['price'] === '' || $row['price'] === null) ? null : $row['price'],
                'highlight' => (bool) ($row['highlight'] ?? false),
                'active' => (bool) ($row['active'] ?? false),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ]);
        }

        $this->loadPlans();

        $this->dispatch('swal:success', [
            'title' => 'Formatos atualizados!',
            'text' => 'Os preços e descrições já estão valendo na página Anuncie.',
            'timer' => 2500,
            'showConfirmButton' => false,
        ]);
    }

    private function loadPlans(): void
    {
        $this->rows = Plan::query()
            ->orderByDesc('highlight')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Plan $plan): array => [
                'id' => $plan->id,
                'name' => $plan->name,
                'size' => $plan->width && $plan->height ? "{$plan->width}×{$plan->height}" : '—',
                'description' => (string) ($plan->description ?? ''),
                'price' => $plan->price !== null ? (string) $plan->price : '',
                'highlight' => (bool) $plan->highlight,
                'active' => (bool) $plan->active,
                'sort_order' => (int) $plan->sort_order,
            ])
            ->all();
    }

    public function render()
    {
        return view('livewire.dashboard.vendas.plan-index', [
            'title' => 'Formatos e Preços',
        ]);
    }
}
