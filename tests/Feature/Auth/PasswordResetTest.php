<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\ResetPassword;
use App\Mail\Auth\ResetPasswordMail;
use App\Mail\Auth\TwoFactorCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_esqueci_senha_e_exibida_com_layout_tailwind(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSeeLivewire(ForgotPassword::class)
            ->assertDontSee('adminlte.min.css');
    }

    public function test_pagina_redefinir_senha_e_exibida(): void
    {
        $this->get(route('password.reset', ['token' => 'token-teste', 'email' => 'teste@example.com']))
            ->assertOk()
            ->assertSeeLivewire(ResetPassword::class)
            ->assertDontSee('adminlte.min.css');
    }

    public function test_solicita_link_de_redefinicao_para_usuario_ativo(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'name' => 'Renato Silva',
            'email' => 'renato@example.com',
            'status' => 1,
        ]);

        Livewire::test(ForgotPassword::class)
            ->set('email', $user->email)
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('sent', true)
            ->assertSet('email', '');

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user) {
            if (! $mail->hasTo($user->email) || $mail->userName !== $user->name) {
                return false;
            }

            $query = parse_url($mail->resetUrl, PHP_URL_QUERY);
            parse_str((string) $query, $params);

            return str_contains($mail->resetUrl, '/auth/redefinir-senha/')
                && preg_match('#/auth/redefinir-senha/([^/?]+)#', $mail->resetUrl, $matches) === 1
                && ! empty($matches[1])
                && ($params['email'] ?? null) === $user->email;
        });

        $this->assertDatabaseHas('password_resets', ['email' => $user->email]);
    }

    public function test_nao_revela_se_email_nao_esta_cadastrado(): void
    {
        Mail::fake();

        Livewire::test(ForgotPassword::class)
            ->set('email', 'desconhecido@example.com')
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        Mail::assertNothingSent();
    }

    public function test_nao_envia_link_para_usuario_inativo(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'inativo@example.com',
            'status' => 0,
        ]);

        Livewire::test(ForgotPassword::class)
            ->set('email', $user->email)
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        Mail::assertNothingSent();
        $this->assertDatabaseMissing('password_resets', ['email' => $user->email]);
    }

    public function test_valida_email_na_solicitacao(): void
    {
        Mail::fake();

        Livewire::test(ForgotPassword::class)
            ->set('email', 'email-invalido')
            ->call('sendResetLink')
            ->assertHasErrors(['email'])
            ->assertDispatched('toast')
            ->assertSet('sent', false);

        Mail::assertNothingSent();
    }

    public function test_limita_solicitacoes_de_link(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'limite-reset@example.com',
            'status' => 1,
        ]);

        RateLimiter::clear('forgot-password|limite-reset@example.com|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(ForgotPassword::class)
                ->set('email', $user->email)
                ->call('sendResetLink')
                ->assertHasNoErrors();
        }

        Livewire::test(ForgotPassword::class)
            ->set('email', $user->email)
            ->call('sendResetLink')
            ->assertHasErrors(['email'])
            ->assertSet('sent', false);

        Mail::assertSentCount(5);

        RateLimiter::clear('forgot-password|limite-reset@example.com|127.0.0.1');
    }

    public function test_redefine_senha_com_token_valido_e_limpa_dados_de_2fa(): void
    {
        $user = User::factory()->create([
            'email' => 'redefinir@example.com',
            'password' => 'senhaAntiga123',
            'status' => 1,
            'two_factor_code_hash' => Hash::make('123456'),
            'two_factor_code_expires_at' => now()->addMinutes(10),
            'two_factor_code_sent_at' => now(),
        ]);

        $token = Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'NovaSenha123')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        $user->refresh();

        $this->assertTrue(Hash::check('NovaSenha123', $user->password));
        $this->assertFalse(Hash::check('senhaAntiga123', $user->password));
        $this->assertNull($user->two_factor_code_hash);
        $this->assertNull($user->two_factor_code_expires_at);
        $this->assertNull($user->two_factor_code_sent_at);
        $this->assertDatabaseMissing('password_resets', ['email' => $user->email]);
        $this->assertSame('success', session('toast.type'));
    }

    public function test_nova_senha_do_reset_funciona_no_login_e_exige_2fa(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'fluxo@example.com',
            'password' => 'senhaAntiga123',
            'status' => 1,
        ]);

        $token = Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'NovaSenha123')
            ->call('resetPassword')
            ->assertRedirect(route('login'));

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'NovaSenha123')
            ->call('login')
            ->assertHasNoErrors()
            ->assertSet('showCodeForm', true);

        $this->assertGuest();
        Mail::assertSent(TwoFactorCodeMail::class, fn (TwoFactorCodeMail $mail) => $mail->hasTo($user->email));
    }

    public function test_token_invalido_nao_altera_senha(): void
    {
        $user = User::factory()->create([
            'email' => 'token-invalido@example.com',
            'password' => 'senhaAntiga123',
            'status' => 1,
        ]);

        Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, ['token' => 'token-errado'])
            ->set('email', $user->email)
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'NovaSenha123')
            ->call('resetPassword')
            ->assertHasErrors(['email'])
            ->assertDispatched('toast');

        $this->assertTrue(Hash::check('senhaAntiga123', $user->fresh()->password));
        $this->assertDatabaseHas('password_resets', ['email' => $user->email]);
    }

    public function test_token_expirado_nao_altera_senha(): void
    {
        $user = User::factory()->create([
            'email' => 'token-expirado@example.com',
            'password' => 'senhaAntiga123',
            'status' => 1,
        ]);

        $token = Password::broker()->createToken($user);
        DB::table('password_resets')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'NovaSenha123')
            ->call('resetPassword')
            ->assertHasErrors(['email']);

        $this->assertTrue(Hash::check('senhaAntiga123', $user->fresh()->password));
    }

    public function test_valida_senha_forte_e_confirmacao_no_reset(): void
    {
        $user = User::factory()->create([
            'email' => 'senha-fraca@example.com',
            'password' => 'senhaAntiga123',
            'status' => 1,
        ]);

        $token = Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)
            ->set('password', '12345678')
            ->set('password_confirmation', '12345678')
            ->call('resetPassword')
            ->assertHasErrors(['password']);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'OutraSenha123')
            ->call('resetPassword')
            ->assertHasErrors(['password']);

        $this->assertTrue(Hash::check('senhaAntiga123', $user->fresh()->password));
    }

    public function test_email_de_redefinicao_renderiza_link_e_validade(): void
    {
        $html = (new ResetPasswordMail('https://example.com/reset/token', 'Renato', 60))->render();

        $this->assertStringContainsString('https://example.com/reset/token', $html);
        $this->assertStringContainsString('60 minutos', $html);
        $this->assertStringContainsString('Renato', $html);
    }
}
