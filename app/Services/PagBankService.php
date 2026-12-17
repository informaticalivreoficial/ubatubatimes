<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyPlan;
use App\Models\Invoice;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Integração com a API de Pedidos do PagBank para cobranças PIX
 * (planos recorrentes do Guia de Ubatuba).
 */
class PagBankService
{
    public function configured(): bool
    {
        return filled(config('services.pagbank.token'));
    }

    public function baseUrl(): string
    {
        return config('services.pagbank.sandbox', true)
            ? 'https://sandbox.api.pagseguro.com'
            : 'https://api.pagseguro.com';
    }

    /**
     * URL pública que recebe as notificações do PagBank. Em produção pode ser
     * o webhook central no n8n (PAGBANK_WEBHOOK_URL), que valida a assinatura e
     * encaminha para /api/webhook/pagbank deste app. Sem configuração válida,
     * usa diretamente a rota local do app.
     */
    public function webhookUrl(): string
    {
        $configured = trim((string) config('services.pagbank.webhook_url'));

        if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($configured, PHP_URL_SCHEME));

            if (in_array($scheme, ['http', 'https'], true)) {
                return $configured;
            }
        }

        return route('webhook.pagbank');
    }

    /**
     * Identificador de referência do pedido. Inclui o prefixo do projeto para
     * que o webhook central no n8n consiga rotear eventos de várias aplicações
     * que compartilham a mesma conta PagBank.
     */
    public function invoiceReference(Invoice $invoice): string
    {
        $prefix = strtolower(trim((string) config('services.pagbank.reference_prefix', 'ubatubatimes')));
        $prefix = preg_replace('/[^a-z0-9]+/', '-', $prefix) ?: 'ubatubatimes';
        $prefix = trim($prefix, '-') ?: 'ubatubatimes';

        return $prefix . '-invoice-' . $invoice->id;
    }

    /**
     * Cria um pedido com QR Code PIX para a fatura informada.
     *
     * @param  array{name: string, email?: ?string, tax_id: string, phone?: ?string}  $customer
     * @return array{order_id: string, charge_id: string, status: string, pix_code: string, expires_at: CarbonInterface}
     */
    public function createPixCharge(
        Invoice $invoice,
        Company $company,
        CompanyPlan $plan,
        array $customer,
        ?CarbonInterface $expiresAt = null
    ): array {
        if (! $this->configured()) {
            throw new RuntimeException('Integração com o PagBank não configurada.');
        }

        $expiresAt ??= now()->addDays(3);
        $amount = (int) round(((float) $plan->price) * 100);

        $phone = $this->splitPhone($customer['phone'] ?? $company->whatsappNumber() ?? '');
        $referenceId = $this->invoiceReference($invoice);

        $payload = [
            'reference_id' => $referenceId,
            'customer' => array_filter([
                'name' => trim((string) $customer['name']),
                'email' => $customer['email'] ?? $company->email,
                'tax_id' => preg_replace('/\D/', '', (string) $customer['tax_id']),
                'phones' => $phone
                    ? [[
                        'country' => '55',
                        'area' => $phone[0],
                        'number' => $phone[1],
                        'type' => 'MOBILE',
                    ]]
                    : [],
            ]),
            'items' => [[
                'reference_id' => 'plan-' . $plan->slug,
                'name' => 'Plano ' . $plan->name . ' - Guia de Ubatuba' . ($invoice->is_renewal ? ' (renovação)' : ''),
                'quantity' => 1,
                'unit_amount' => $amount,
            ]],
            'charges' => [[
                'reference_id' => $referenceId,
                'description' => 'Plano ' . $plan->name . ' do Guia de Ubatuba',
                'amount' => [
                    'value' => $amount,
                    'currency' => 'BRL',
                ],
                'payment_method' => [
                    'type' => 'PIX',
                    'pix' => [
                        'expiration_date' => $expiresAt->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
                    ],
                ],
            ]],
            'notification_urls' => [$this->webhookUrl()],
        ];

        $response = Http::withToken((string) config('services.pagbank.token'))
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->baseUrl() . '/orders', $payload);

        if ($response->failed()) {
            Log::error('PagBank: falha ao criar pedido PIX', [
                'invoice' => $invoice->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException($this->resolveErrorMessage($response->status(), $response->json()));
        }

        $data = $response->json();
        $charge = $data['charges'][0] ?? [];
        $pixCode = $charge['qr_code']['text'] ?? null;

        if (empty($data['id']) || empty($charge['id']) || empty($pixCode)) {
            Log::error('PagBank: resposta sem dados do PIX', [
                'invoice' => $invoice->id,
                'body' => $response->body(),
            ]);

            throw new RuntimeException('O PagBank não retornou os dados do PIX.');
        }

        return [
            'order_id' => (string) $data['id'],
            'charge_id' => (string) $charge['id'],
            'status' => (string) ($charge['status'] ?? 'WAITING'),
            'pix_code' => (string) $pixCode,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Traduz os erros conhecidos do PagBank para mensagens acionáveis em
     * português. Os detalhes técnicos completos continuam no log.
     */
    private function resolveErrorMessage(int $status, mixed $body): string
    {
        $error = is_array($body) ? ($body['error_messages'][0] ?? []) : [];
        $code = (string) ($error['code'] ?? '');
        $errorKey = (string) ($error['error'] ?? '');

        if ($code === '40010' || $errorKey === 'PIX_KEY_NOT_FOUND') {
            return 'O pagamento via PIX está temporariamente indisponível: a conta PagBank configurada não possui uma chave PIX ativa. Tente novamente mais tarde ou fale com o nosso comercial.';
        }

        if ($status === 401 || $status === 403 || $code === 'UNAUTHORIZED') {
            return 'O pagamento via PIX está temporariamente indisponível: o PagBank recusou as credenciais da integração. Verifique o token e o ambiente (sandbox/produção) configurados.';
        }

        $description = $error['description'] ?? $error['message'] ?? null;

        return is_string($description) && $description !== ''
            ? $description
            : 'Não foi possível gerar a cobrança PIX no PagBank.';
    }

    /**
     * Consulta um pedido no PagBank (usado pela conciliação automática).
     *
     * @return array<string, mixed>|null
     */
    public function consultOrder(string $orderId): ?array
    {
        if (! $this->configured()) {
            return null;
        }

        try {
            $response = Http::withToken((string) config('services.pagbank.token'))
                ->acceptJson()
                ->timeout(15)
                ->get($this->baseUrl() . '/orders/' . urlencode($orderId));

            if ($response->failed()) {
                Log::warning('PagBank: falha ao consultar pedido', [
                    'order' => $orderId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            return $response->json();
        } catch (\Throwable $exception) {
            Log::warning('PagBank: erro ao consultar pedido', [
                'order' => $orderId,
                'erro' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Extrai o status mais relevante de um payload de pedido/cobrança.
     */
    public function extractStatus(array $payload): ?string
    {
        if (! empty($payload['charges']) && is_array($payload['charges'])) {
            $statuses = array_filter(array_map(
                fn ($charge) => is_array($charge) ? ($charge['status'] ?? null) : null,
                $payload['charges']
            ));

            if (in_array('PAID', $statuses, true)) {
                return 'PAID';
            }

            return $statuses[0] ?? null;
        }

        if (! empty($payload['status'])) {
            return (string) $payload['status'];
        }

        return null;
    }

    /**
     * Descobre o ID da fatura pelo reference_id (invoice-123) ou pelos IDs
     * do PagBank (pedido/cobrança).
     */
    public function extractInvoiceId(array $payload): ?int
    {
        $references = [$payload['reference_id'] ?? null];

        if (! empty($payload['charges']) && is_array($payload['charges'])) {
            foreach ($payload['charges'] as $charge) {
                if (is_array($charge)) {
                    $references[] = $charge['reference_id'] ?? null;
                }
            }
        }

        foreach ($references as $reference) {
            // Aceita o formato legado invoice-123 e o prefixado
            // ubatubatimes-invoice-123 usado no roteamento pelo n8n.
            if (is_string($reference) && preg_match('/^(?:[a-z0-9]+-)?invoice-(\d+)$/i', $reference, $matches)) {
                return (int) $matches[1];
            }
        }

        return null;
    }

    /**
     * Extrai o paid_at (ISO) do payload, quando presente.
     */
    public function extractPaidAt(array $payload): ?CarbonInterface
    {
        $candidates = [$payload['paid_at'] ?? null];

        if (! empty($payload['charges']) && is_array($payload['charges'])) {
            foreach ($payload['charges'] as $charge) {
                if (is_array($charge)) {
                    $candidates[] = $charge['paid_at'] ?? null;
                }
            }
        }

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                try {
                    return \Carbon\Carbon::parse($candidate);
                } catch (\Throwable) {
                    // ignora data inválida
                }
            }
        }

        return null;
    }

    public function verifyWebhookSignature(string $rawBody, ?string $signature): bool
    {
        $token = (string) config('services.pagbank.token');
        $signature = trim((string) $signature);

        if ($token === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash('sha256', $token . '-' . $rawBody), $signature);
    }

    /**
     *@return array{0: string, 1: string}|null
     */
    private function splitPhone(string $value): ?array
    {
        $digits = preg_replace('/\D/', '', $value);

        if (str_starts_with($digits, '55') && in_array(strlen($digits), [12, 13], true)) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) < 10) {
            return null;
        }

        return [substr($digits, 0, 2), substr($digits, 2)];
    }
}
