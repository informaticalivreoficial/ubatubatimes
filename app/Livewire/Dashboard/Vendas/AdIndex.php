<?php

namespace App\Livewire\Dashboard\Vendas;

use App\Models\Ad;
use App\Models\Company;
use App\Models\Plan;
use Livewire\Attributes\On;
use Livewire\Component;

class AdIndex extends Component
{
    private const SORTABLE_FIELDS = [
        'alias_name',
        'plan',
        'start_date',
        'end_date',
        'active',
        'created_at',
    ];

    public string $search = '';
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE_FIELDS, true)) {
            return;
        }

        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc'
            ? 'desc'
            : 'asc';

        $this->sortField = $field;
    }

    public function delete($id): void
    {
        $this->dispatch('swal:confirm', [
            'title'             => 'Excluir Anúncio?',
            'text'              => 'Essa ação não pode ser desfeita.',
            'icon'              => 'warning',
            'confirmButtonText' => 'Sim, excluir',
            'cancelButtonText'  => 'Cancelar',
            'confirmEvent'      => 'deleteAd',
            'confirmParams'     => [$id],
        ]);
    }

    #[On('deleteAd')]
    public function deleteAd($id): void
    {
        try {
            Ad::findOrFail($id)->delete();

            $this->dispatch('swal:success', [
                'title'             => 'Excluído!',
                'text'              => 'Anúncio removido com sucesso!',
                'timer'             => 2000,
                'showConfirmButton' => false,
            ]);
        } catch (\Exception $e) {
            $this->dispatch('swal:error', [
                'title' => 'Erro!',
                'icon'  => 'error',
                'text'  => 'Não foi possível excluir o anúncio.',
            ]);
        }
    }

    public function render()
    {
        $search = trim($this->search);

        $query = Ad::with([
            'company.invoices' => fn ($query) => $query->where('status', 'paid'),
            'plan',
            'contract',
        ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('company', fn ($query) => $query->where('alias_name', 'like', "%{$search}%"))
                        ->orWhereHas('plan', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhere('title', 'like', "%{$search}%");
                });
            });

        if ($this->sortField === 'alias_name') {
            $query->orderBy(
                Company::select('alias_name')
                    ->whereColumn('companies.id', 'ads.company_id'),
                $this->sortDirection
            );
        } elseif ($this->sortField === 'plan') {
            $query->orderBy(
                Plan::select('name')
                    ->whereColumn('plans.id', 'ads.plan_id'),
                $this->sortDirection
            );
        } else {
            $query->orderBy($this->sortField, $this->sortDirection);
        }

        return view('livewire.dashboard.vendas.ad-index', [
            'ads'   => $query->get(),
            'title' => 'Listar Anúncios',
        ]);
    }
}
