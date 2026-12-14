<?php

namespace App\Livewire\Web;

use App\Models\Company;
use App\Models\CompanyPlan;
use App\Services\PlanPaymentService;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Throwable;

/**
 * Formulário público de contratação de plano pago: identifica a empresa pelo
 * e-mail cadastrado, coleta CPF/CNPJ (exigido pelo PagBank) e gera o PIX.
 */
class ContratarPlano extends Component
{
    public string $planSlug = '';

    public ?string $company_email = null;
    public ?string $customer_name = null;
    public ?string $tax_id = null;
    public ?string $phone = null;

    public bool $companyFound = false;
    public ?string $companyName = null;

    public function mount(string $planSlug, ?string $prefillCompany = null): void
    {
        $this->planSlug = $planSlug;

        if ($prefillCompany) {
            $company = Company::query()->where('slug', $prefillCompany)->first();

            if ($company) {
                $this->fillFromCompany($company);
            }
        }
    }

    public function updatedCompanyEmail($value): void
    {
        $this->companyFound = false;
        $this->companyName = null;

        $email = strtolower(trim((string) $value));

        if ($email === '') {
            return;
        }

        $company = $this->findCompany($email);

        if ($company) {
            $this->fillFromCompany($company);
        }
    }

    public function submit()
    {
        $this->validate([
            'company_email' => 'required|email|max:255',
            'customer_name' => 'required|string|min:3|max:120',
            'tax_id' => ['required', 'string', function ($attribute, $value, $fail) {
                $digits = preg_replace('/\D/', '', (string) $value);

                if (! in_array(strlen($digits), [11, 14], true)) {
                    $fail('Informe um CPF (11 dígitos) ou CNPJ (14 dígitos) válido.');
                }
            }],
            'phone' => ['required', 'string', function ($attribute, $value, $fail) {
                $digits = preg_replace('/\D/', '', (string) $value);

                if (str_starts_with($digits, '55') && in_array(strlen($digits), [12, 13], true)) {
                    $digits = substr($digits, 2);
                }

                if (strlen($digits) < 10 || strlen($digits) > 11) {
                    $fail('Informe um celular com DDD (ex.: (12) 99999-0000).');
                }
            }],
        ], [
            'company_email.required' => 'Informe o e-mail cadastrado da empresa.',
            'company_email.email' => 'Informe um e-mail válido.',
            'customer_name.required' => 'Informe o nome completo do responsável.',
            'tax_id.required' => 'Informe o CPF ou CNPJ do responsável.',
            'phone.required' => 'Informe um celular/WhatsApp para contato.',
        ]);

        $email = strtolower(trim((string) $this->company_email));
        $company = $this->findCompany($email);

        if (! $company) {
            $this->addError('company_email', 'Não encontramos uma empresa cadastrada com este e-mail. Cadastre sua empresa grátis primeiro.');

            return null;
        }

        $plan = CompanyPlan::query()
            ->where('slug', $this->planSlug)
            ->active()
            ->first();

        if (! $plan || $plan->isFree()) {
            $this->addError('pagamento', 'Este plano não está disponível para contratação no momento.');

            return null;
        }

        try {
            $invoice = app(PlanPaymentService::class)->createCheckout($company, $plan, [
                'name' => trim((string) $this->customer_name),
                'email' => $company->email ?: $email,
                'tax_id' => preg_replace('/\D/', '', (string) $this->tax_id),
                'phone' => preg_replace('/\D/', '', (string) $this->phone),
            ]);

            return redirect()->route('web.guiaPagamento', ['token' => $invoice->public_token]);
        } catch (Throwable $exception) {
            Log::error('ContratarPlano: falha ao criar cobrança', [
                'plan' => $this->planSlug,
                'company' => $company->id,
                'erro' => $exception->getMessage(),
            ]);

            $this->addError('pagamento', $exception->getMessage() ?: 'Não foi possível gerar o pagamento agora. Tente novamente em instantes.');

            return null;
        }
    }

    private function findCompany(string $email): ?Company
    {
        return Company::query()
            ->where(function ($query) use ($email) {
                $query->where('email', $email)
                    ->orWhere('responsable_email', $email);
            })
            ->orderByDesc('status')
            ->orderByDesc('id')
            ->first();
    }

    private function fillFromCompany(Company $company): void
    {
        $this->companyFound = true;
        $this->companyName = $company->alias_name;

        if (empty($this->company_email)) {
            $this->company_email = $company->email ?: $company->responsable_email;
        }

        if (empty($this->customer_name)) {
            $this->customer_name = $company->responsable_name;
        }

        if (empty($this->tax_id)) {
            $this->tax_id = $company->digits('document_company') ?: $company->digits('responsable_cpf') ?: null;
        }

        if (empty($this->phone)) {
            $this->phone = $company->whatsappNumber() ?: $company->digits('cell_phone') ?: null;
        }
    }

    public function render()
    {
        $plan = CompanyPlan::query()->where('slug', $this->planSlug)->active()->firstOrFail();

        return view('livewire.web.contratar-plano', [
            'plan' => $plan,
        ]);
    }
}
