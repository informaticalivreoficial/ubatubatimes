<?php

namespace App\Livewire\Dashboard\Profile;

use App\Models\User;
use App\Traits\WithToastr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Alterar senha')]
class ChangePassword extends Component
{
    use WithToastr;

    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $saved = false;

    public function updatePassword(): void
    {
        $this->saved = false;

        try {
            $this->validate([
                'currentPassword' => ['required', 'string'],
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'max:72',
                    'confirmed',
                    'different:currentPassword',
                    'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
                ],
            ], [
                'currentPassword.required' => 'Informe sua senha atual.',
                'password.required' => 'Informe a nova senha.',
                'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
                'password.max' => 'A senha deve ter no máximo 72 caracteres.',
                'password.confirmed' => 'A confirmação da nova senha não confere.',
                'password.different' => 'A nova senha deve ser diferente da senha atual.',
                'password.regex' => 'A senha deve conter pelo menos uma letra e um número.',
            ]);
        } catch (ValidationException $exception) {
            $this->toastError('Revise os campos para continuar.');

            throw $exception;
        }

        /** @var User $user */
        $user = Auth::user();
        $throttleKey = 'change-password|' . $user->id . '|' . request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $message = "Muitas tentativas. Aguarde {$seconds} segundos e tente novamente.";
            $this->addError('currentPassword', $message);
            $this->toastError($message);

            return;
        }

        if (! Hash::check($this->currentPassword, $user->password)) {
            RateLimiter::hit($throttleKey, 300);

            $this->addError('currentPassword', 'A senha atual informada está incorreta.');
            $this->toastError('A senha atual informada está incorreta.');

            return;
        }

        $user->forceFill([
            'password' => $this->password,
            'remember_token' => Str::random(60),
            'two_factor_code_hash' => null,
            'two_factor_code_expires_at' => null,
            'two_factor_code_sent_at' => null,
        ])->save();

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $this->reset(['currentPassword', 'password', 'password_confirmation']);
        $this->resetErrorBag();
        $this->saved = true;

        $this->toastSuccess('Senha alterada com sucesso.');
    }

    public function render()
    {
        return view('livewire.dashboard.profile.change-password');
    }
}
