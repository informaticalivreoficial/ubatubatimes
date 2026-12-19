<?php

namespace App\Livewire\Dashboard\Vendas;

use App\Models\Invoice;
use App\Services\PagHiperService;
use App\Traits\WithToastr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class InvoiceIndex extends Component
{
    use WithToastr;

    private const STATUSES = ['pending', 'overdue', 'paid', 'canceled'];

    public string $search = '';
    public string $status = '';

    public function setStatus(string $status): void
    {
        if ($status !== '' && ! in_array($status, self::STATUSES, true)) {
            return;
        }

        $this->status = $status;
    }

    public function generateBoleto($id): void
    {
        $invoice = Invoice::findOrFail($id);

        // 🔒 Evita duplicidade
        if ($invoice->external_id) {
            $this->toastError('Boleto já foi gerado.');
            return;
        }

        try {
            $service = app(PagHiperService::class);

            $result = $service->createBoleto($invoice, $invoice->company);

            if (empty($result['transaction_id'])) {
                throw new \Exception('Resposta inválida do PagHiper');
            }

            $invoice->update([
                'external_id'    => $result['transaction_id'],
                'boleto_url'     => $result['boleto_url'] ?? null,
                'payment_method' => 'boleto',
            ]);

            $this->toastSuccess('Boleto gerado com sucesso!');

        } catch (\Throwable $e) {
            Log::error('InvoiceIndex: erro ao gerar boleto', [
                'invoice_id' => $id,
                'erro'       => $e->getMessage(),
            ]);

            $this->toastError('Erro ao gerar boleto: ' . $e->getMessage());
        }
    }

    public function markAsPaid($id): void
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->markAsPaid();

        $this->toastSuccess('Marcado como pago!');
    }

    public function cancel($id): void
    {
        $invoice = Invoice::findOrFail($id);

        $invoice->update([
            'status' => 'canceled',
        ]);

        $this->toastSuccess('Fatura cancelada com sucesso!');
    }

    public function render()
    {
        $title = 'Lista de Faturas';
        $search = trim($this->search);

        $all = Invoice::with(['company', 'contract.plan'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('company', fn ($query) => $query->where('alias_name', 'like', "%{$search}%"))
                        ->orWhereHas('contract.plan', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->get();

        $invoices = $this->status === ''
            ? $all
            : $all->filter(fn (Invoice $invoice): bool => $this->effectiveStatus($invoice) === $this->status)->values();

        return view('livewire.dashboard.vendas.invoice-index', [
            'title'        => $title,
            'invoices'     => $invoices,
            'summary'      => $this->buildSummary($all),
            'statusCounts' => $this->buildStatusCounts($all),
        ]);
    }

    /**
     * Status exibido na interface, considerando faturas pendentes vencidas.
     */
    private function effectiveStatus(Invoice $invoice): string
    {
        if ($invoice->status === 'paid') {
            return 'paid';
        }

        if ($invoice->status === 'canceled') {
            return 'canceled';
        }

        if ($invoice->isOverdue()) {
            return 'overdue';
        }

        return $invoice->status === 'overdue' ? 'overdue' : 'pending';
    }

    /**
     * @return array{total:int,amount:float,open:int,open_amount:float,paid_amount:float,overdue:int}
     */
    private function buildSummary(Collection $invoices): array
    {
        $open = $invoices->filter(
            fn (Invoice $invoice): bool => in_array($this->effectiveStatus($invoice), ['pending', 'overdue'], true)
        );

        return [
            'total'        => $invoices->count(),
            'amount'       => (float) $invoices->sum('amount'),
            'open'         => $open->count(),
            'open_amount'  => (float) $open->sum('amount'),
            'paid_amount'  => (float) $invoices
                ->filter(fn (Invoice $invoice): bool => $this->effectiveStatus($invoice) === 'paid')
                ->sum('amount'),
            'overdue'      => $invoices
                ->filter(fn (Invoice $invoice): bool => $this->effectiveStatus($invoice) === 'overdue')
                ->count(),
        ];
    }

    /**
     * @return array<string,int>
     */
    private function buildStatusCounts(Collection $invoices): array
    {
        $counts = ['total' => $invoices->count(), 'pending' => 0, 'overdue' => 0, 'paid' => 0, 'canceled' => 0];

        foreach ($invoices as $invoice) {
            $counts[$this->effectiveStatus($invoice)]++;
        }

        return $counts;
    }
}
