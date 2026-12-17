<?php

namespace App\Livewire\Portal;

use App\Mail\Web\EcosystemMail;
use App\Models\Company;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

/**
 * Login da área do anunciante por link mágico: o e-mail precisa estar cadastrado
 * como e-mail da empresa ou do responsável. O link é enviado com validade de
 * 15 minutos e só autentica depois de confirmado na tela própria.
 */
class Login extends Component
{
    public string $email = '';

    public bool $sent = false;

    public function submit(): void
    {
        $this->validate([
            'email' => 'required|email|max:255',
        ], [
            'email.required' => 'Informe o e-mail cadastrado da empresa.',
            'email.email' => 'Informe um e-mail válido.',
        ]);

        $email = strtolower(trim($this->email));
        $throttleKey = 'portal-login|' . Str::transliterate($email) . '|' . request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Muitas tentativas. Aguarde {$seconds} segundos e tente novamente.");

            return;
        }

        RateLimiter::hit($throttleKey);

        $companies = Company::query()
            ->where(function ($query) use ($email) {
                $query->whereRaw('LOWER(email) = ?', [$email])
                    ->orWhereRaw('LOWER(responsable_email) = ?', [$email]);
            })
            ->orderByDesc('status')
            ->orderByDesc('id')
            ->get();

        foreach ($companies as $company) {
            $token = $company->generateMagicToken();
            $url = route('web.portal.login.confirm', ['token' => $token]);

            try {
                Mail::to($email)->send(new EcosystemMail(
                    'Seu acesso à área do anunciante - Guia de Ubatuba',
                    'Acesse a área do anunciante',
                    [
                        "Recebemos uma solicitação de acesso para {$company->alias_name}.",
                        'Clique no botão abaixo para confirmar o acesso. O link é válido por 15 minutos.',
                        'Se você não solicitou este acesso, ignore este e-mail.',
                    ],
                    'Entrar na área do anunciante',
                    $url,
                    'Olá!'
                ));
            } catch (Throwable $exception) {
                Log::warning('PortalLogin: falha ao enviar link mágico', [
                    'company' => $company->id,
                    'erro' => $exception->getMessage(),
                ]);
            }
        }

        // Resposta idêntica para e-mails cadastrados ou não (evita enumeração).
        $this->reset('email');
        $this->sent = true;
    }

    public function resetForm(): void
    {
        $this->sent = false;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.portal.login');
    }
}
