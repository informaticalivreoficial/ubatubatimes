<?php

namespace App\Livewire\Dashboard\Reports;

use App\Services\Reports\PostReportService;
use Livewire\Component;

class Posts extends Component
{
    public string $period = '30';
    public string $type = 'all';
    public string $status = 'all';

    public array $report = [];

    public array $labels = [];
    public array $data = [];

    public function mount(): void
    {
        $this->loadData();
    }

    public function updatedPeriod(): void
    {
        $this->loadData();
    }

    public function updatedType(): void
    {
        $this->loadData();
    }

    public function updatedStatus(): void
    {
        $this->loadData();
    }

    public function clearFilters(): void
    {
        $this->period = '30';
        $this->type = 'all';
        $this->status = 'all';

        $this->loadData();
    }

    public function loadData(): void
    {
        $this->report = app(PostReportService::class)->build(
            (int) $this->period,
            $this->type,
            $this->status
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
        return view('livewire.dashboard.reports.posts', [
            'title' => 'Relatório de Artigos e Notícias',
        ]);
    }
}
