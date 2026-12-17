<?php

namespace App\Livewire\Auth;

use App\Helpers\Renato;
use App\Models\Config;
use App\Models\User;
use App\Services\AdminTwoFactorService;
use App\Traits\WithToastr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
class Login extends Component
{
    use WithToastr;

    public string $email = '';

    public string $password = '';

    public string $code = '';

    public bool $showCodeForm = false;

    public string $maskedEmail = '';

    public function mount(AdminTwoFactorService $twoFactor): void
    {
        $pendingUserId = session('auth.2fa.user_id');

        if (! $pendingUserId) {
            return;
        }

        $user = User::find($pendingUserId);

        if (! $user || (int) $user->status !== 1 || ! $user->two_factor_code_hash) {
            session()->forget('auth.2fa.user_id');

            return;
        }

        $this->showCodeForm = true;
        $this->maskedEmail = $twoFactor->maskEmail($user->email);
    }

    public function login(AdminTwoFactorService $twoFactor): mixed
    {
        try {
            $this->validate();
        } catch (ValidationException $exception) {
            $this->toastError('Preencha e-mail e senha corretamente.');

            throw $exception;
        }

        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->toastError("Muitas tentativas. Aguarde {$seconds} segundos.");

            return null;
        }

        // Valida sem autenticar: a sessão só recebe o usuário após o código do e-mail.
        if (! Auth::validate([
            'email' => $this->email,
            'password' => $this->password,
        ])) {
            RateLimiter::hit($throttleKey);

            $this->addError('email', __('auth.failed'));
            $this->toastError('E-mail ou senha inválidos.');

            return null;
        }

        $user = User::where('email', $this->email)->first();

        if (! $user) {
            RateLimiter::hit($throttleKey);

            $this->addError('email', __('auth.failed'));
            $this->toastError('E-mail ou senha inválidos.');

            return null;
        }

        if ((int) $user->status !== 1) {
            $this->toastError('Seu usuário está inativo. Entre em contato com o administrador.');

            return null;
        }

        $sendKey = $this->sendThrottleKey($user);

        if (RateLimiter::tooManyAttempts($sendKey, 5)) {
            $seconds = RateLimiter::availableIn($sendKey);
            $this->toastError("Muitos códigos solicitados. Aguarde {$seconds} segundos.");

            return null;
        }

        if (! $twoFactor->send($user)) {
            $this->toastError('Não foi possível enviar o código de verificação. Tente novamente.');

            return null;
        }

        RateLimiter::hit($sendKey, 600);
        RateLimiter::hit($throttleKey);

        session()->regenerate();
        session(['auth.2fa.user_id' => $user->id]);

        $this->password = '';
        $this->code = '';
        $this->showCodeForm = true;
        $this->maskedEmail = $twoFactor->maskEmail($user->email);
        $this->resetErrorBag();

        $this->toastInfo('Enviamos um código de verificação para ' . $this->maskedEmail . '.');

        return null;
    }

    public function verifyCode(AdminTwoFactorService $twoFactor): mixed
    {
        $pendingUserId = session('auth.2fa.user_id');

        if (! $pendingUserId) {
            $this->showCodeForm = false;
            $this->addError('code', 'Sessão de verificação expirada. Faça login novamente.');
            $this->toastError('Sessão de verificação expirada. Faça login novamente.');

            return null;
        }

        $user = User::find($pendingUserId);

        if (! $user || (int) $user->status !== 1) {
            session()->forget('auth.2fa.user_id');
            $this->showCodeForm = false;
            $this->toastError('Não foi possível concluir a verificação. Faça login novamente.');

            return null;
        }

        $throttleKey = $this->verifyThrottleKey($user);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('code', "Muitas tentativas. Aguarde {$seconds} segundos.");
            $this->toastError("Muitas tentativas. Aguarde {$seconds} segundos.");

            return null;
        }

        try {
            $this->code = trim($this->code);

            $this->validate([
                'code' => ['required', 'digits:' . AdminTwoFactorService::CODE_LENGTH],
            ], [
                'code.required' => 'Informe o código recebido por e-mail.',
                'code.digits' => 'O código deve ter ' . AdminTwoFactorService::CODE_LENGTH . ' dígitos.',
            ]);
        } catch (ValidationException $exception) {
            $this->toastError('Informe o código de 6 dígitos enviado por e-mail.');

            throw $exception;
        }

        if (! $twoFactor->verify($user, $this->code)) {
            RateLimiter::hit($throttleKey, 300);
            $this->addError('code', 'Código inválido ou expirado.');
            $this->toastError('Código inválido ou expirado.');

            return null;
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear(Str::transliterate(Str::lower($user->email) . '|' . request()->ip()));

        Auth::login($user);

        session()->regenerate();
        session()->forget('auth.2fa.user_id');
        session([
            'auth.two_factor_user_id' => $user->id,
            'auth.two_factor_at' => now()->getTimestamp(),
        ]);

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->save();

        $this->code = '';
        $this->showCodeForm = false;
        $this->maskedEmail = '';
        $this->resetErrorBag();

        session()->flash('toast', [
            'type' => 'success',
            'message' => 'Bem-vindo de volta, ' . Renato::getPrimeiroNome($user->name) . '!',
        ]);

        return redirect()->route('admin');
    }

    public function resendCode(AdminTwoFactorService $twoFactor): void
    {
        $pendingUserId = session('auth.2fa.user_id');

        if (! $pendingUserId) {
            $this->showCodeForm = false;
            $this->toastError('Sessão de verificação expirada. Faça login novamente.');

            return;
        }

        $user = User::find($pendingUserId);

        if (! $user || (int) $user->status !== 1) {
            session()->forget('auth.2fa.user_id');
            $this->showCodeForm = false;
            $this->toastError('Não foi possível reenviar o código. Faça login novamente.');

            return;
        }

        $sendKey = $this->sendThrottleKey($user);

        if (RateLimiter::tooManyAttempts($sendKey, 5)) {
            $seconds = RateLimiter::availableIn($sendKey);
            $this->addError('code', "Muitos códigos solicitados. Aguarde {$seconds} segundos.");
            $this->toastError("Muitos códigos solicitados. Aguarde {$seconds} segundos.");

            return;
        }

        $wait = $twoFactor->secondsUntilResend($user);

        if ($wait > 0) {
            $message = "Aguarde {$wait} segundos para solicitar um novo código.";
            $this->addError('code', $message);
            $this->toastWarning($message);

            return;
        }

        if (! $twoFactor->send($user)) {
            $this->toastError('Não foi possível reenviar o código. Tente novamente.');

            return;
        }

        RateLimiter::hit($sendKey, 600);

        $this->code = '';
        $this->resetErrorBag('code');
        $this->toastInfo('Novo código enviado para ' . $this->maskedEmail . '.');
    }

    public function cancelTwoFactor(AdminTwoFactorService $twoFactor): void
    {
        $pendingUserId = session('auth.2fa.user_id');

        if ($pendingUserId && ($user = User::find($pendingUserId))) {
            $twoFactor->clear($user);
        }

        session()->forget('auth.2fa.user_id');

        $this->code = '';
        $this->showCodeForm = false;
        $this->maskedEmail = '';
        $this->resetErrorBag();
    }

    #[Title('Login')]
    public function render()
    {
        return view('livewire.auth.login', [
            'config' => Config::first(),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'password.required' => 'Informe a senha.',
            'password.min' => 'A senha deve ter no mínimo :min caracteres.',
        ];
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email) . '|' . request()->ip());
    }

    protected function sendThrottleKey(User $user): string
    {
        return 'admin-2fa-send|' . $user->id;
    }

    protected function verifyThrottleKey(User $user): string
    {
        return 'admin-2fa-verify|' . $user->id . '|' . request()->ip();
    }
}
