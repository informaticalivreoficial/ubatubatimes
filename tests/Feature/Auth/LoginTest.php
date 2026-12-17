<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnsureTwoFactorAuthenticated;
use App\Livewire\Auth\Login;
use App\Mail\Auth\TwoFactorCodeMail;
use App\Models\User;
use App\Services\AdminTwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function extractTwoFactorCode(User $user, ?int $index = null): string
    {
        $mailables = Mail::sent(TwoFactorCodeMail::class)
            ->filter(fn (TwoFactorCodeMail $mail) => $mail->hasTo($user->email))
            ->values();

        $mail = $index === null ? $mailables->last() : $mailables->get($index);

        $this->assertNotNull($mail, 'Nenhum e-mail de 2FA encontrado para o usuário.');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $mail->code);

        return $mail->code;
    }

    public function test_pagina_de_login_e_exibida(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeLivewire(Login::class)
            ->assertDontSee('adminlte.min.css');
    }

    public function test_validacao_exige_email_e_senha(): void
    {
        Livewire::test(Login::class)
            ->set('email', '')
            ->set('password', '')
            ->call('login')
            ->assertHasErrors([
                'email' => 'required',
                'password' => 'required',
            ])
            ->assertDispatched('toast');
    }

    public function test_validacao_exige_email_valido_e_senha_minima(): void
    {
        Livewire::test(Login::class)
            ->set('email', 'email-invalido')
            ->set('password', '123')
            ->call('login')
            ->assertHasErrors([
                'email' => 'email',
                'password' => 'min',
            ])
            ->assertDispatched('toast');
    }

    public function test_credenciais_invalidas_exibem_erro(): void
    {
        Mail::fake();

        Livewire::test(Login::class)
            ->set('email', 'naoexiste@example.com')
            ->set('password', 'secret123')
            ->call('login')
            ->assertHasErrors(['email'])
            ->assertDispatched('toast');

        $this->assertGuest();
        Mail::assertNothingSent();
    }

    public function test_usuario_inativo_nao_autentica_nem_recebe_codigo(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'password' => 'secret123',
            'status' => 0,
        ]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->call('login')
            ->assertDispatched('toast');

        $this->assertGuest();
        Mail::assertNothingSent();
    }

    public function test_credenciais_validas_nao_autenticam_antes_do_codigo_de_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'name' => 'Renato Silva',
            'password' => 'secret123',
            'status' => 1,
        ]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->call('login')
            ->assertHasNoErrors()
            ->assertSet('showCodeForm', true)
            ->assertSet('password', '')
            ->assertDispatched('toast');

        $this->assertGuest();

        $code = $this->extractTwoFactorCode($user);
        $user->refresh();

        $this->assertNotNull($user->two_factor_code_hash);
        $this->assertNotSame($code, $user->two_factor_code_hash);
        $this->assertTrue($user->two_factor_code_expires_at->isFuture());
        $this->assertTrue($user->two_factor_code_sent_at->isToday());
        $this->assertSame($user->id, session('auth.2fa.user_id'));

        Mail::assertSent(TwoFactorCodeMail::class, fn (TwoFactorCodeMail $mail) => $mail->hasTo($user->email));
    }

    public function test_codigo_valido_autentica_e_redireciona_para_admin(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'name' => 'Renato Silva',
            'password' => 'secret123',
            'status' => 1,
        ]);

        $component = Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->call('login');

        $code = $this->extractTwoFactorCode($user);

        $component
            ->set('code', $code)
            ->call('verifyCode')
            ->assertHasNoErrors()
            ->assertSet('showCodeForm', false)
            ->assertRedirect(route('admin'));

        $user->refresh();

        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, session('auth.two_factor_user_id'));
        $this->assertNotNull(session('auth.two_factor_at'));
        $this->assertNull(session('auth.2fa.user_id'));
        $this->assertNull($user->two_factor_code_hash);
        $this->assertNull($user->two_factor_code_expires_at);
        $this->assertNull($user->two_factor_code_sent_at);
        $this->assertNotNull($user->last_login_at);
        $this->assertNotEmpty($user->last_login_ip);
        $this->assertEquals('Bem-vindo de volta, Renato!', session('toast.message'));
        $this->assertEquals('success', session('toast.type'));
    }

    public function test_codigo_invalido_nao_autentica(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'password' => 'secret123',
            'status' => 1,
        ]);

        $component = Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->call('login');

        $code = $this->extractTwoFactorCode($user);
        $wrongCode = $code === '000000' ? '111111' : '000000';

        $component
            ->set('code', $wrongCode)
            ->call('verifyCode')
            ->assertHasErrors(['code'])
            ->assertDispatched('toast');

        $this->assertGuest();
        $this->assertNotNull($user->fresh()->two_factor_code_hash);
    }

    public function test_codigo_expirado_e_rejeitado(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'password' => 'secret123',
            'status' => 1,
        ]);

        $component = Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->call('login');

        $code = $this->extractTwoFactorCode($user);

        $this->travel(AdminTwoFactorService::CODE_TTL_MINUTES + 1)->minutes();

        $component
            ->set('code', $code)
            ->call('verifyCode')
            ->assertHasErrors(['code'])
            ->assertDispatched('toast');

        $this->assertGuest();
        $this->assertNull($user->fresh()->two_factor_code_hash);
    }

    public function test_reenviar_codigo_invalida_o_anterior_e_respeita_intervalo(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'password' => 'secret123',
            'status' => 1,
        ]);

        $component = Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->call('login');

        $firstCode = $this->extractTwoFactorCode($user);

        $component->call('resendCode')->assertHasErrors(['code']);
        Mail::assertSentCount(1);

        $this->travel(AdminTwoFactorService::RESEND_COOLDOWN_SECONDS + 1)->seconds();

        $component
            ->call('resendCode')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        Mail::assertSentCount(2);
        $secondCode = $this->extractTwoFactorCode($user);

        if ($secondCode === $firstCode) {
            $this->markTestSkipped('Código aleatório coincidiu; cenário não determinístico.');
        }

        $component
            ->set('code', $firstCode)
            ->call('verifyCode')
            ->assertHasErrors(['code']);

        $this->assertGuest();

        $component
            ->set('code', $secondCode)
            ->call('verifyCode')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_bloqueia_muitas_tentativas_de_codigo(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'password' => 'secret123',
            'status' => 1,
        ]);

        $component = Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->call('login');

        $code = $this->extractTwoFactorCode($user);
        $wrongCode = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $component->set('code', $wrongCode)->call('verifyCode');
        }

        $component
            ->set('code', $code)
            ->call('verifyCode')
            ->assertHasErrors(['code'])
            ->assertDispatched('toast');

        $this->assertGuest();

        RateLimiter::clear('admin-2fa-verify|' . $user->id . '|127.0.0.1');
    }

    public function test_voltar_para_login_cancela_codigo_pendente(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'password' => 'secret123',
            'status' => 1,
        ]);

        $component = Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'secret123')
            ->call('login');

        $this->extractTwoFactorCode($user);

        $component
            ->call('cancelTwoFactor')
            ->assertSet('showCodeForm', false);

        $this->assertNull(session('auth.2fa.user_id'));
        $this->assertNull($user->fresh()->two_factor_code_hash);
    }

    public function test_middleware_bloqueia_admin_sem_2fa_concluido(): void
    {
        $user = User::factory()->create(['status' => 1]);

        $this->actingAs($user);

        $request = Request::create('/admin', 'GET');
        $request->setLaravelSession($this->app['session']->driver());
        $request->setUserResolver(fn () => $user);

        $response = (new EnsureTwoFactorAuthenticated())->handle($request, fn () => response('ok'));

        $this->assertSame(route('login'), $response->getTargetUrl());
        $this->assertGuest();
    }

    public function test_acesso_ao_admin_sem_2fa_redireciona_para_login(): void
    {
        $user = User::factory()->create(['status' => 1]);

        $this->actingAs($user)
            ->get(route('admin'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_middleware_permite_admin_com_2fa_concluido_na_sessao(): void
    {
        $user = User::factory()->create(['status' => 1]);

        $this->actingAs($user);

        $session = $this->app['session']->driver();
        $session->put([
            'auth.two_factor_user_id' => $user->id,
            'auth.two_factor_at' => now()->getTimestamp(),
        ]);

        $request = Request::create('/admin', 'GET');
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        $response = (new EnsureTwoFactorAuthenticated())->handle($request, fn () => response('ok'));

        $this->assertSame('ok', $response->getContent());
        $this->assertAuthenticatedAs($user);
    }

    public function test_email_de_2fa_renderiza_codigo_e_validade(): void
    {
        $html = (new TwoFactorCodeMail('123456', 'Renato', 10))->render();

        $this->assertStringContainsString('123456', $html);
        $this->assertStringContainsString('10 minutos', $html);
    }

    public function test_bloqueia_apos_muitas_tentativas(): void
    {
        $email = 'throttle@example.com';
        $key = Str::transliterate(strtolower($email) . '|' . '127.0.0.1');

        RateLimiter::clear($key);

        for ($i = 0; $i < 10; $i++) {
            RateLimiter::hit($key);
        }

        Livewire::test(Login::class)
            ->set('email', $email)
            ->set('password', 'secret123')
            ->call('login')
            ->assertDispatched('toast');

        $this->assertGuest();

        RateLimiter::clear($key);
    }
}
