<?php

namespace App\Services;

use App\Mail\Web\EcosystemMail;
use App\Models\Company;
use App\Models\CompanyPlan;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\EcosystemNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Centraliza as notificações do ecossistema comercial do Guia:
 * banco de dados (notificações do admin e da empresa), e-mail e Telegram.
 *
 * Nenhuma falha de notificação interrompe o fluxo principal (cadastro,
 * pagamento etc.): tudo é registrado no log.
 */
class EcosystemNotifier
{
    public function __construct(private TelegramService $telegram)
    {
    }

    /**
     * Usuários do admin que recebem as notificações no painel.
     */
    public function adminUsers(): Collection
    {
        try {
            return User::query()
                ->where('status', 1)
                ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super-admin', 'admin']))
                ->get();
        } catch (Throwable $exception) {
            Log::warning('EcosystemNotifier: falha ao listar admins', ['erro' => $exception->getMessage()]);

            return collect();
        }
    }

    public function adminEmail(): ?string
    {
        $email = config('mail.contact_to') ?: config('mail.from.address');

        return $email ?: null;
    }

    /* ---------------------------------------------------------------------
     | Eventos do ciclo de vida
     | ------------------------------------------------------------------- */

    public function companyRegistered(Company $company): void
    {
        $editUrl = route('companies.edit', ['company' => $company->id]);
        $category = $company->categoriaObject?->title;

        $this->notifyAdmins(
            [
                'type' => 'company_created',
                'title' => 'Nova empresa cadastrada no Guia',
                'message' => $company->alias_name . ' aguarda aprovação para entrar no ar.',
                'description' => trim(($company->city ? $company->city . ' • ' : '') . ($company->email ?: '')),
                'url' => $editUrl,
                'color' => 'info',
            ],
            'Nova empresa cadastrada no Guia: ' . $company->alias_name,
            'Nova empresa cadastrada no Guia de Ubatuba',
            [
                'Empresa: ' . $company->alias_name,
                'Responsável: ' . $company->responsable_name . ' (' . $company->responsable_email . ')',
                'Contato: ' . ($company->whatsapp ?: $company->cell_phone ?: $company->email),
                'Categoria: ' . ($category ?: 'não informada'),
                'Cidade/Bairro: ' . trim(($company->city ?: '') . ' ' . ($company->neighborhood ?: '')),
                'A empresa entrou como pendente e precisa ser revisada e publicada no painel.',
            ],
            'Revisar e publicar',
            $editUrl,
            '🏪 Nova empresa cadastrada no Guia',
            [
                'Empresa' => $company->alias_name,
                'Responsável' => $company->responsable_name,
                'E-mail' => $company->email,
                'WhatsApp' => $company->whatsapp ?: $company->cell_phone,
                'Categoria' => $category,
                'Status' => 'Pendente de aprovação',
            ]
        );

        $url = route('web.guiaEmpresa', ['slug' => $company->slug]);

        $this->notifyCompany(
            $company,
            [
                'type' => 'registration_received',
                'title' => 'Cadastro recebido',
                'message' => 'Recebemos o cadastro de ' . $company->alias_name . ' no Guia de Ubatuba.',
                'description' => 'Nossa equipe vai revisar as informações e publicar em até 2 dias úteis.',
                'url' => $url,
                'color' => 'info',
            ],
            'Recebemos o cadastro da sua empresa no Guia de Ubatuba',
            'Cadastro recebido!',
            [
                'Recebemos o cadastro de ' . $company->alias_name . ' no Guia de Ubatuba.',
                'Nossa equipe vai revisar as informações e publicar o perfil em até 2 dias úteis, no plano Gratuito.',
                'Se você quiser mais visibilidade desde já, é possível contratar um plano de destaque com pagamento via PIX.',
            ],
            'Ver planos para empresas',
            route('web.guiaPlanos')
        );
    }

    public function planContracted(Invoice $invoice, bool $renewal = false): void
    {
        $company = $invoice->company;
        $plan = $invoice->companyPlan;

        if (! $company || ! $plan) {
            return;
        }

        $amount = 'R$ ' . number_format((float) $invoice->amount, 2, ',', '.');
        $paymentUrl = $invoice->paymentUrl();
        $adminUrl = route('vendas.invoices.index');

        if ($renewal) {
            $expiresLabel = $company->plan_expires_at?->format('d/m/Y');

            $this->notifyAdmins(
                [
                    'type' => 'subscription',
                    'title' => 'Renovação gerada: ' . $company->alias_name,
                    'message' => "PIX de renovação do plano {$plan->name} ({$amount}) gerado.",
                    'description' => 'Plano atual vence em ' . ($expiresLabel ?: '—') . '.',
                    'url' => $adminUrl,
                    'color' => 'warning',
                ],
                "Renovação de plano gerada: {$company->alias_name}",
                'Renovação de plano gerada automaticamente',
                [
                    'Empresa: ' . $company->alias_name,
                    'Plano: ' . $plan->name . ' (' . $amount . ')',
                    'Vencimento atual: ' . ($expiresLabel ?: '—'),
                    'A empresa recebeu o link do PIX para renovar automaticamente.',
                ],
                'Ver faturas',
                $adminUrl,
                '🔄 Renovação de plano gerada',
                [
                    'Empresa' => $company->alias_name,
                    'Plano' => $plan->name,
                    'Valor' => $amount,
                    'Vence em' => $expiresLabel,
                ]
            );

            $this->notifyCompany(
                $company,
                [
                    'type' => 'plan_renewal',
                    'title' => 'Renovação do plano ' . $plan->name,
                    'message' => 'Seu plano vence em ' . ($expiresLabel ?: 'poucos dias') . '. Pague o PIX para manter o destaque.',
                    'description' => 'Valor: ' . $amount,
                    'url' => $paymentUrl,
                    'color' => 'warning',
                ],
                "Seu plano {$plan->name} está perto de vencer",
                "Renove o plano {$plan->name}",
                [
                    "O plano {$plan->name} da empresa {$company->alias_name} vence em " . ($expiresLabel ?: 'poucos dias') . '.',
                    "Para manter os benefícios ativos, pague o PIX no valor de {$amount} pelo link abaixo.",
                    'A confirmação é automática: assim que o pagamento cair, o plano é renovado.',
                ],
                'Pagar renovação via PIX',
                $paymentUrl
            );

            return;
        }

        $this->notifyAdmins(
            [
                'type' => 'subscription',
                'title' => 'Plano contratado: ' . $company->alias_name,
                'message' => "Contratou o plano {$plan->name} ({$amount}) e aguarda o pagamento PIX.",
                'description' => 'Fatura #' . $invoice->id . ' • ' . $plan->period_label,
                'url' => $adminUrl,
                'color' => 'warning',
            ],
            "Plano contratado: {$company->alias_name} - {$plan->name}",
            'Novo plano contratado no Guia',
            [
                'Empresa: ' . $company->alias_name,
                'Plano: ' . $plan->name . ' (' . $amount . ')',
                'Fatura: #' . $invoice->id,
                'Status: aguardando pagamento via PIX.',
            ],
            'Ver faturas',
            $adminUrl,
            '💳 Plano contratado no Guia',
            [
                'Empresa' => $company->alias_name,
                'Plano' => $plan->name,
                'Valor' => $amount,
                'Status' => 'Aguardando pagamento PIX',
            ]
        );

        $this->notifyCompany(
            $company,
            [
                'type' => 'plan_contracted',
                'title' => 'Pedido do plano ' . $plan->name . ' registrado',
                'message' => 'Finalize o pagamento via PIX para ativar o plano.',
                'description' => 'Valor: ' . $amount . ' • Fatura #' . $invoice->id,
                'url' => $paymentUrl,
                'color' => 'warning',
            ],
            "Pedido do plano {$plan->name} registrado - pagamento via PIX",
            "Finalize o pagamento do plano {$plan->name}",
            [
                "Registramos a contratação do plano {$plan->name} para {$company->alias_name}.",
                "Valor: {$amount}.",
                'Use o link abaixo (ou o QR Code PIX) para pagar. A ativação é automática assim que o PagBank confirmar o pagamento.',
            ],
            'Pagar com PIX',
            $paymentUrl
        );
    }

    public function paymentConfirmed(Invoice $invoice): void
    {
        $company = $invoice->company;
        $plan = $invoice->companyPlan;

        if (! $company || ! $plan) {
            return;
        }

        $amount = 'R$ ' . number_format((float) $invoice->amount, 2, ',', '.');
        $expiresLabel = $company->plan_expires_at?->format('d/m/Y');
        $companyUrl = route('web.guiaEmpresa', ['slug' => $company->slug]);
        $adminUrl = route('vendas.invoices.index');

        $this->notifyAdmins(
            [
                'type' => 'invoice_paid',
                'title' => 'Pagamento confirmado: ' . $company->alias_name,
                'message' => "Plano {$plan->name} ativado até " . ($expiresLabel ?: '—') . " ({$amount}).",
                'description' => 'Fatura #' . $invoice->id . ' paga via PIX/PagBank.' . ($invoice->is_renewal ? ' Renovação automática.' : ''),
                'url' => $adminUrl,
                'color' => 'success',
            ],
            "Pagamento confirmado: {$company->alias_name} - {$plan->name}",
            'Pagamento PIX confirmado automaticamente',
            [
                'Empresa: ' . $company->alias_name,
                'Plano: ' . $plan->name,
                'Valor: ' . $amount,
                'Fatura: #' . $invoice->id . ' marcada como paga.',
                'Plano ativo até: ' . ($expiresLabel ?: '—'),
            ],
            'Ver faturas',
            $adminUrl,
            '✅ Pagamento confirmado no Guia',
            [
                'Empresa' => $company->alias_name,
                'Plano' => $plan->name,
                'Valor' => $amount,
                'Ativo até' => $expiresLabel,
                'Fatura' => '#' . $invoice->id,
            ]
        );

        $this->notifyCompany(
            $company,
            [
                'type' => 'plan_activated',
                'title' => 'Plano ' . $plan->name . ' ativado!',
                'message' => 'Sua empresa está com o plano ativo até ' . ($expiresLabel ?: '—') . '.',
                'description' => 'Pagamento de ' . $amount . ' confirmado (fatura #' . $invoice->id . ').',
                'url' => $companyUrl,
                'color' => 'success',
            ],
            "Pagamento confirmado - plano {$plan->name} ativado",
            "Plano {$plan->name} ativado!",
            [
                "O pagamento de {$amount} do plano {$plan->name} da empresa {$company->alias_name} foi confirmado.",
                'O plano está ativo até ' . ($expiresLabel ?: '—') . '.',
                'Sua empresa já aparece com os benefícios do plano no Guia de Ubatuba.',
            ],
            'Ver minha empresa no Guia',
            $companyUrl
        );
    }

    public function planExpired(Company $company, ?CompanyPlan $oldPlan = null): void
    {
        $planName = $oldPlan?->name ?? 'pago';
        $plansUrl = route('web.guiaPlanos');
        $adminUrl = route('companies.edit', ['company' => $company->id]);

        $this->notifyAdmins(
            [
                'type' => 'subscription',
                'title' => 'Plano expirado: ' . $company->alias_name,
                'message' => "O plano {$planName} venceu e a empresa voltou ao plano Gratuito.",
                'description' => '',
                'url' => $adminUrl,
                'color' => 'secondary',
            ],
            "Plano expirado: {$company->alias_name}",
            'Plano de empresa expirado',
            [
                'Empresa: ' . $company->alias_name,
                'Plano expirado: ' . $planName,
                'A empresa foi rebaixada para o plano Gratuito automaticamente.',
            ],
            'Ver empresa',
            $adminUrl,
            '⏰ Plano expirado no Guia',
            [
                'Empresa' => $company->alias_name,
                'Plano' => $planName,
                'Ação' => 'Rebaixada para o plano Gratuito',
            ]
        );

        $this->notifyCompany(
            $company,
            [
                'type' => 'plan_expired',
                'title' => 'Seu plano expirou',
                'message' => "O plano {$planName} de {$company->alias_name} expirou e voltou para o plano Gratuito.",
                'description' => 'Sua página continua no ar; para recuperar o destaque é só contratar novamente.',
                'url' => $plansUrl,
                'color' => 'warning',
            ],
            "Seu plano {$planName} expirou",
            'Seu plano expirou',
            [
                "O plano {$planName} da empresa {$company->alias_name} expirou e o perfil voltou para o plano Gratuito.",
                'Sua página continua publicada no Guia de Ubatuba, sem o destaque e o selo.',
                'Para reativar, é só contratar um plano novamente pelo site com pagamento via PIX.',
            ],
            'Ver planos e reativar',
            $plansUrl
        );
    }

    public function pixExpired(Invoice $invoice): void
    {
        $company = $invoice->company;
        $plan = $invoice->companyPlan;

        if (! $company || ! $plan) {
            return;
        }

        $checkoutUrl = route('web.guiaContratarPlano', ['slug' => $plan->slug]);

        $this->notifyCompany(
            $company,
            [
                'type' => 'invoice_expired',
                'title' => 'PIX expirado',
                'message' => "O PIX do plano {$plan->name} expirou. Gere um novo pagamento para ativar.",
                'description' => 'Fatura #' . $invoice->id,
                'url' => $checkoutUrl,
                'color' => 'warning',
            ],
            "O PIX do plano {$plan->name} expirou",
            'PIX expirado',
            [
                "O QR Code PIX da fatura #{$invoice->id} do plano {$plan->name} expirou sem confirmação de pagamento.",
                'Se ainda quiser ativar o plano, é só gerar uma nova cobrança pelo site.',
            ],
            'Gerar novo PIX',
            $checkoutUrl
        );
    }

    /* ---------------------------------------------------------------------
     | Canais
     | ------------------------------------------------------------------- */

    private function notifyAdmins(
        array $dbData,
        string $mailSubject,
        string $mailTitle,
        array $mailLines,
        ?string $actionText,
        ?string $actionUrl,
        string $telegramTitle,
        array $telegramFields
    ): void {
        foreach ($this->adminUsers() as $user) {
            try {
                $user->notify(new EcosystemNotification($dbData));
            } catch (Throwable $exception) {
                Log::warning('EcosystemNotifier: falha ao criar notificação no BD (admin)', [
                    'user' => $user->id,
                    'erro' => $exception->getMessage(),
                ]);
            }
        }

        if ($email = $this->adminEmail()) {
            $this->sendMail($email, $mailSubject, $mailTitle, $mailLines, $actionText, $actionUrl);
        }

        try {
            $this->telegram->notify($telegramTitle, $telegramFields);
        } catch (Throwable $exception) {
            Log::warning('EcosystemNotifier: falha no Telegram', ['erro' => $exception->getMessage()]);
        }
    }

    private function notifyCompany(
        Company $company,
        array $dbData,
        string $mailSubject,
        string $mailTitle,
        array $mailLines,
        ?string $actionText = null,
        ?string $actionUrl = null
    ): void {
        try {
            $company->notify(new EcosystemNotification($dbData));
        } catch (Throwable $exception) {
            Log::warning('EcosystemNotifier: falha ao criar notificação no BD (empresa)', [
                'company' => $company->id,
                'erro' => $exception->getMessage(),
            ]);
        }

        $emails = collect([$company->email, $company->responsable_email])
            ->filter(fn ($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values();

        foreach ($emails as $email) {
            $this->sendMail($email, $mailSubject, $mailTitle, $mailLines, $actionText, $actionUrl);
        }
    }

    private function sendMail(
        string $to,
        string $subject,
        string $title,
        array $lines,
        ?string $actionText = null,
        ?string $actionUrl = null
    ): void {
        try {
            $siteName = config('app.name') ?: 'Ubatuba Times';

            Mail::to($to)->send(new EcosystemMail(
                $subject,
                $title,
                $lines,
                $actionText,
                $actionUrl,
                'Olá!'
            ));
        } catch (Throwable $exception) {
            Log::warning('EcosystemNotifier: falha ao enviar e-mail', [
                'to' => $to,
                'subject' => $subject,
                'erro' => $exception->getMessage(),
            ]);
        }
    }
}
