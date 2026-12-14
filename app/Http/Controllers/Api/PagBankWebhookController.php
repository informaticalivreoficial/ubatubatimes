<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\PagBankService;
use App\Services\PlanPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Recebe as notificações do PagBank sobre os pedidos PIX dos planos do Guia.
 *
 * Valida o header x-authenticity-token (SHA-256 de token + payload bruto),
 * localiza a fatura pelo reference_id (invoice-123) ou pelos IDs do PagBank
 * e confirma o pagamento de forma idempotente.
 */
class PagBankWebhookController extends Controller
{
    public function handle(
        Request $request,
        PagBankService $pagbank,
        PlanPaymentService $payments
    ): JsonResponse {
        $raw = $request->getContent();
        $signature = $request->header('x-authenticity-token');

        if (! $pagbank->verifyWebhookSignature($raw, $signature)) {
            Log::warning('PagBank webhook: assinatura inválida ou token não configurado', [
                'ip' => $request->ip(),
                'has_signature' => ! empty($signature),
            ]);

            return response()->json(['message' => 'Assinatura inválida.'], 401);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            return response()->json(['message' => 'Payload inválido.'], 400);
        }

        $invoice = $this->findInvoice($payload, $pagbank);

        if (! $invoice) {
            Log::info('PagBank webhook: fatura não encontrada para o evento', [
                'order_id' => $payload['id'] ?? null,
                'reference_id' => $payload['reference_id'] ?? null,
            ]);

            // Responde 200 para o PagBank não ficar reenviando um evento inútil.
            return response()->json(['message' => 'Evento ignorado.']);
        }

        $status = $pagbank->extractStatus($payload);

        if ($status === 'PAID') {
            $payments->confirmPayment($invoice, $payload);
        } elseif (in_array($status, ['CANCELED', 'DECLINED'], true)) {
            $payments->closePending($invoice, 'canceled');
        }

        return response()->json(['message' => 'OK']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function findInvoice(array $payload, PagBankService $pagbank): ?Invoice
    {
        $invoiceId = $pagbank->extractInvoiceId($payload);

        if ($invoiceId) {
            $invoice = Invoice::find($invoiceId);

            if ($invoice) {
                return $invoice;
            }
        }

        $providerId = $payload['id'] ?? null;

        if (is_string($providerId) && $providerId !== '') {
            return Invoice::query()
                ->where('pagbank_order_id', $providerId)
                ->orWhere('pagbank_charge_id', $providerId)
                ->first();
        }

        return null;
    }
}
