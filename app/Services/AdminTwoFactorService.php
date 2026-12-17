<?php

namespace App\Services;

use App\Mail\Auth\TwoFactorCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AdminTwoFactorService
{
    public const CODE_LENGTH = 6;

    public const CODE_TTL_MINUTES = 10;

    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Gera um novo código, salva apenas o hash no usuário e envia por e-mail.
     * Em caso de falha no envio, limpa o código para não deixar estado inválido.
     */
    public function send(User $user): bool
    {
        $code = str_pad((string) random_int(0, 999999), self::CODE_LENGTH, '0', STR_PAD_LEFT);
        $now = now();

        $user->forceFill([
            'two_factor_code_hash' => Hash::make($code),
            'two_factor_code_expires_at' => $now->copy()->addMinutes(self::CODE_TTL_MINUTES),
            'two_factor_code_sent_at' => $now,
        ])->save();

        try {
            Mail::to($user->email)->send(new TwoFactorCodeMail(
                $code,
                $user->name,
                self::CODE_TTL_MINUTES
            ));
        } catch (Throwable $exception) {
            Log::error('2FA admin: falha ao enviar código por e-mail', [
                'user_id' => $user->id,
                'erro' => $exception->getMessage(),
            ]);

            $this->clear($user);

            return false;
        }

        return true;
    }

    /**
     * Valida o código informado. Em caso de sucesso, consome o código (uso único).
     */
    public function verify(User $user, string $code): bool
    {
        $hash = $user->two_factor_code_hash;
        $expiresAt = $user->two_factor_code_expires_at;

        if (! $hash || ! $expiresAt) {
            return false;
        }

        if (now()->greaterThan($expiresAt)) {
            $this->clear($user);

            return false;
        }

        if (! Hash::check($code, $hash)) {
            return false;
        }

        $this->clear($user);

        return true;
    }

    public function clear(User $user): void
    {
        $user->forceFill([
            'two_factor_code_hash' => null,
            'two_factor_code_expires_at' => null,
            'two_factor_code_sent_at' => null,
        ])->save();
    }

    public function secondsUntilResend(User $user): int
    {
        if (! $user->two_factor_code_sent_at) {
            return 0;
        }

        $availableAt = $user->two_factor_code_sent_at->copy()->addSeconds(self::RESEND_COOLDOWN_SECONDS);

        if (now()->greaterThanOrEqualTo($availableAt)) {
            return 0;
        }

        return (int) ceil(now()->diffInSeconds($availableAt));
    }

    public function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);

        if (count($parts) !== 2) {
            return $email;
        }

        [$local, $domain] = $parts;
        $visible = mb_substr($local, 0, 1);

        return $visible . str_repeat('*', max(2, mb_strlen($local) - 1)) . '@' . $domain;
    }
}
