<?php

namespace App\Livewire\Dashboard\Vendas;

use App\Models\AdContract;
use App\Models\Company;
use App\Models\Plan;
use Livewire\Attributes\On;
use Livewire\Component;

class AdContractIndex extends Component
{
    private const SORTABLE_FIELDS = [
        'alias_name',
        'plan',
        'price',
        'start_date',
        'end_date',
        'active',
        'created_at',
    ];

    private const STATUSES = ['running', 'pending', 'inactive'];

    public string $search = '';
    public string $status = '';
    public string $sortField = 'created_at';
    public string $sortDirection = 'desc';

    public function setStatus(string $status): void
    {
        if ($status !== '' && ! in_array($status, self::STATUSES, true)) {
            return;
        }

        $this->status = $status;
    }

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

    public function delete($id)
    {
        $this->dispatch('swal:confirm', [
            'title'             => 'Excluir Contrato?',
            'text'              => 'Essa ação não pode ser desfeita.',
            'icon'              => 'warning',
            'confirmButtonText' => 'Sim, excluir',
            'cancelButtonText'  => 'Cancelar',
            'confirmEvent'      => 'deleteContract',
            'confirmParams'     => [$id],
        ]);
    }

    #[On('deleteContract')]
    public function deleteContract($id): void
    {
        try {
            AdContract::findOrFail($id)->delete();

            $this->dispatch('swal:success', [
                'title'             => 'Excluído!',
                'text'              => 'Contrato removido com sucesso!',
                'timer'             => 2000,
                'showConfirmButton' => false,
            ]);
        } catch (\Exception $e) {
            $this->dispatch('swal:error', [
                'title' => 'Erro!',
                'icon'  => 'error',
                'text'  => 'Não foi possível excluir o contrato.',
            ]);
        }
    }

    public function generateInvoice($id): void
    {
        try {
            $contract = AdContract::findOrFail($id);

            // Bloqueia geração se for contrato free
            if ($contract->free) {
                $this->dispatch('swal:warning', [
                    'title' => 'Atenção!',
                    'icon'  => 'warning',
                    'text'  => 'Contratos free não geram fatura.',
                ]);

                return;
            }

            $contract->generateInvoice();

            $this->dispatch('swal:success', [
                'title'             => 'Fatura gerada!',
                'text'              => 'A fatura foi criada com sucesso.',
                'timer'             => 2000,
                'showConfirmButton' => false,
            ]);
        } catch (\Exception $e) {
            $this->dispatch('swal:error', [
                'title' => 'Erro!',
                'icon'  => 'error',
                'text'  => 'Não foi possível gerar a fatura.',
            ]);
        }
    }

    public function render()
    {
        $search = trim($this->search);

        $query = AdContract::with([
            'company',
            'plan',
            'invoices' => fn ($query) => $query->where('status', 'paid'),
        ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('company', fn ($query) => $query->where('alias_name', 'like', "%{$search}%"))
                        ->orWhereHas('plan', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            });

        if ($this->sortField === 'alias_name') {
            $query->orderBy(
                Company::select('alias_name')
                    ->whereColumn('companies.id', 'ad_contracts.company_id'),
                $this->sortDirection
            );
        } elseif ($this->sortField === 'plan') {
            $query->orderBy(
                Plan::select('name')
                    ->whereColumn('plans.id', 'ad_contracts.plan_id'),
                $this->sortDirection
            );
        } else {
            $query->orderBy($this->sortField, $this->sortDirection);
        }

        $contracts = $query->get();

        $counts = ['total' => $contracts->count(), 'running' => 0, 'pending' => 0, 'inactive' => 0];

        foreach ($contracts as $contract) {
            $counts[$this->effectiveStatus($contract)]++;
        }

        $visible = $this->status === ''
            ? $contracts
            : $contracts->filter(fn (AdContract $contract): bool => $this->effectiveStatus($contract) === $this->status)->values();

        $activeRevenue = $contracts
            ->filter(fn (AdContract $contract): bool => ! $contract->free && $this->effectiveStatus($contract) === 'running')
            ->sum('price');

        return view('livewire.dashboard.vendas.ad-contract-index', [
            'contracts'     => $visible,
            'statusCounts'  => $counts,
            'activeRevenue' => (float) $activeRevenue,
            'title'         => 'Lista de Contratos',
        ]);
    }

    /**
     * Situação efetiva do contrato considerando vigência e pagamento.
     */
    private function effectiveStatus(AdContract $contract): string
    {
        if (! $contract->isActive()) {
            return 'inactive';
        }

        if (! $contract->hasValidPayment()) {
            return 'pending';
        }

        return 'running';
    }
}
