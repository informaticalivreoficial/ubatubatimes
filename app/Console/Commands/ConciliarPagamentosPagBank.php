<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Services\PagBankService;
use App\Services\PlanPaymentService;
use Illuminate\Console\Command;

/**
 * Rede de segurança do webhook: consulta no PagBank as faturas PIX pendentes,
 * confirma pagamentos que o webhook eventualmente não recebeu e expira as
 * cobranças cujo QR Code venceu (avisando a empresa).
 */
class ConciliarPagamentosPagBank extends Command
{
    protected $signature = 'pagbank:conciliar';

    protected $description = 'Concilia pagamentos PIX pendentes do PagBank e expira cobranças vencidas';

    public function handle(PagBankService $pagbank, PlanPaymentService $payments): int
    {
        if (! $pagbank->configured()) {
            $this->info('PagBank não configurado; conciliação ignorada.');

            return self::SUCCESS;
        }

        $invoices = Invoice::query()
            ->with(['company', 'companyPlan'])
            ->where('status', 'pending')
            ->whereNotNull('company_plan_id')
            ->orderBy('id')
            ->limit(20)
            ->get();

        $confirmed = 0;
        $expired = 0;

        foreach ($invoices as $invoice) {
            if ($invoice->pagbank_order_id) {
                $order = $pagbank->consultOrder($invoice->pagbank_order_id);

                if (is_array($order)) {
                    $status = $pagbank->extractStatus($order);

                    if ($status === 'PAID') {
                        if ($payments->confirmPayment($invoice, $order)) {
                            $confirmed++;
                        }

                        continue;
                    }

                    if (in_array($status, ['CANCELED', 'DECLINED'], true)) {
                        $payments->closePending($invoice, 'canceled');

                        continue;
                    }
                }
            }

            if ($invoice->expires_at && $invoice->expires_at->isPast()) {
                $payments->expirePending($invoice);
                $expired++;
            }
        }

        $this->info("Conciliação concluída: {$confirmed} pago(s) confirmado(s), {$expired} PIX expirado(s).");

        return self::SUCCESS;
    }
}
