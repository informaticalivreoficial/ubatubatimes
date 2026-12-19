<?php

namespace App\Livewire\Dashboard\Reports;

use App\Models\CompanyPlan;
use App\Services\Reports\CompanyReportService;
use Livewire\Component;

class Companies extends Component
{
    public string $period = '30';
    public string $status = 'all';
    public string $plan = 'all';

    public array $plans = [];

    public array $report = [];

    public array $labels = [];
    public array $data = [];

    public function mount(): void
    {
        $this->plans = CompanyPlan::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (CompanyPlan $plan): array => [
                'id' => $plan->id,
                'name' => $plan->name,
            ])
            ->all();

        $this->loadData();
    }

    public function updatedPeriod(): void
    {
        $this->loadData();
    }

    public function updatedStatus(): void
    {
        $this->loadData();
    }

    public function updatedPlan(): void
    {
        $this->loadData();
    }

    public function clearFilters(): void
    {
        $this->period = '30';
        $this->status = 'all';
        $this->plan = 'all';

        $this->loadData();
    }

    public function loadData(): void
    {
        $this->report = app(CompanyReportService::class)->build(
            (int) $this->period,
            $this->status,
            $this->plan
        );

        $this->labels = $this->report['chart']['labels'];
        $this->data = $this->report['chart']['data'];

        $this->dispatch('updateChart', [
            'labels' => $this->labels,
            'data' => $this->data,
        ]);
    }

    public function render()
    {
        return view('livewire.dashboard.reports.companies', [
            'title' => 'Relatório de Empresas',
        ]);
    }
}
