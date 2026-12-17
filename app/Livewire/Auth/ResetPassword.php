<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Traits\WithToastr;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.guest')]
class ResetPassword extends Component
{
    use WithToastr;

    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function resetPassword(): mixed
    {
        try {
            $this->validate([
                'token' => ['required'],
                'email' => ['required', 'email', 'max:255'],
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'max:72',
                    'confirmed',
                    'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
                ],
            ], [
                'token.required' => 'Token de redefinição ausente.',
                'email.required' => 'Informe seu e-mail.',
                'email.email' => 'Informe um e-mail válido.',
                'password.required' => 'Informe a nova senha.',
                'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
                'password.max' => 'A senha deve ter no máximo 72 caracteres.',
                'password.confirmed' => 'A confirmação da senha não confere.',
                'password.regex' => 'A senha deve conter pelo menos uma letra e um número.',
            ]);
        } catch (ValidationException $exception) {
            $this->toastError('Revise os campos para continuar.');

            throw $exception;
        }

        $throttleKey = 'reset-password|' . request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $message = "Muitas tentativas. Aguarde {$seconds} segundos e tente novamente.";
            $this->addError('email', $message);
            $this->toastError($message);

            return null;
        }

        $status = Password::broker()->reset([
            'email' => trim($this->email),
            'token' => $this->token,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
        ], function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                'two_factor_code_hash' => null,
                'two_factor_code_expires_at' => null,
                'two_factor_code_sent_at' => null,
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            RateLimiter::clear($throttleKey);

            session()->flash('toast', [
                'type' => 'success',
                'message' => 'Senha redefinida com sucesso. Entre com sua nova senha.',
            ]);

            return redirect()->route('login');
        }

        RateLimiter::hit($throttleKey, 60);

        $message = match ($status) {
            Password::INVALID_TOKEN => 'O link de redefinição é inválido ou expirou. Solicite um novo link.',
            Password::INVALID_USER => 'Não foi possível localizar a conta para este e-mail.',
            default => 'Não foi possível redefinir a senha. Tente novamente.',
        };

        $this->addError('email', $message);
        $this->toastError($message);

        return null;
    }

    #[Title('Redefinir senha')]
    public function render()
    {
        return view('livewire.auth.reset-password');
    }
}
