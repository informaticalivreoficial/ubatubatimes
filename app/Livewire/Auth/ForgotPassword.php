<?php

namespace App\Livewire\Auth;

use App\Mail\Auth\ResetPasswordMail;
use App\Models\User;
use App\Traits\WithToastr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.guest')]
class ForgotPassword extends Component
{
    use WithToastr;

    public string $email = '';

    public bool $sent = false;

    public function sendResetLink(): void
    {
        try {
            $this->validate([
                'email' => ['required', 'email', 'max:255'],
            ], [
                'email.required' => 'Informe seu e-mail.',
                'email.email' => 'Informe um e-mail válido.',
                'email.max' => 'O e-mail informado é muito longo.',
            ]);
        } catch (ValidationException $exception) {
            $this->toastError('Informe um e-mail válido para continuar.');

            throw $exception;
        }

        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $message = "Muitas solicitações. Aguarde {$seconds} segundos e tente novamente.";
            $this->addError('email', $message);
            $this->toastError($message);

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $email = trim($this->email);
        $user = User::whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->first();

        if ($user && (int) $user->status === 1) {
            $token = Password::broker()->createToken($user);
            $expires = (int) config('auth.passwords.users.expire', 60);
            $resetUrl = route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]);

            try {
                Mail::to($user->email)->send(new ResetPasswordMail($resetUrl, $user->name, $expires));
            } catch (Throwable $exception) {
                Log::error('Recuperação de senha: falha ao enviar e-mail', [
                    'user_id' => $user->id,
                    'erro' => $exception->getMessage(),
                ]);
            }
        }

        // Resposta idêntica para e-mails cadastrados ou não (evita enumeração de contas).
        $this->reset('email');
        $this->resetErrorBag();
        $this->sent = true;
    }

    public function resetForm(): void
    {
        $this->sent = false;
        $this->email = '';
        $this->resetErrorBag();
    }

    #[Title('Recuperar senha')]
    public function render()
    {
        return view('livewire.auth.forgot-password');
    }

    protected function throttleKey(): string
    {
        return 'forgot-password|' . mb_strtolower(trim($this->email)) . '|' . request()->ip();
    }
}
