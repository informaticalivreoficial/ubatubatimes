<?php

namespace Tests\Feature\Auth;

use App\Livewire\Dashboard\Profile\ChangePassword;
use App\Models\Config;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::create([
            'app_name' => 'Ubatuba Times',
            'init_date' => 2008,
            'domain' => 'https://ubatubatimes.com.br',
            'email' => 'comercial@ubatubatimes.com.br',
        ]);
    }

    private function userWithTwoFactorSession(): User
    {
        $user = User::factory()->create([
            'password' => 'senhaAtual123',
            'status' => 1,
        ]);

        $this->actingAs($user)->withSession([
            'auth.two_factor_user_id' => $user->id,
            'auth.two_factor_at' => now()->getTimestamp(),
        ]);

        return $user;
    }

    public function test_visitante_e_redirecionado_para_login(): void
    {
        $this->get(route('profile.password'))
            ->assertRedirect(route('login'));
    }

    public function test_usuario_sem_2fa_nao_acessa_alteracao_de_senha(): void
    {
        $user = User::factory()->create(['status' => 1]);

        $this->actingAs($user)
            ->get(route('profile.password'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_pagina_de_alterar_senha_e_exibida_com_2fa(): void
    {
        $this->userWithTwoFactorSession();

        $this->get(route('profile.password'))
            ->assertOk()
            ->assertSeeLivewire(ChangePassword::class)
            ->assertSee('Alterar senha');
    }

    public function test_altera_senha_com_senha_atual_correta(): void
    {
        $user = $this->userWithTwoFactorSession();

        $user->forceFill([
            'two_factor_code_hash' => Hash::make('123456'),
            'two_factor_code_expires_at' => now()->addMinutes(10),
            'two_factor_code_sent_at' => now(),
        ])->save();

        Livewire::test(ChangePassword::class)
            ->set('currentPassword', 'senhaAtual123')
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'NovaSenha123')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSet('saved', true)
            ->assertSet('currentPassword', '')
            ->assertSet('password', '')
            ->assertSet('password_confirmation', '')
            ->assertDispatched('toast');

        $user->refresh();

        $this->assertTrue(Hash::check('NovaSenha123', $user->password));
        $this->assertFalse(Hash::check('senhaAtual123', $user->password));
        $this->assertNull($user->two_factor_code_hash);
        $this->assertNull($user->two_factor_code_expires_at);
        $this->assertNull($user->two_factor_code_sent_at);
    }

    public function test_rejeita_senha_atual_incorreta(): void
    {
        $user = $this->userWithTwoFactorSession();

        Livewire::test(ChangePassword::class)
            ->set('currentPassword', 'senhaErrada123')
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'NovaSenha123')
            ->call('updatePassword')
            ->assertHasErrors(['currentPassword'])
            ->assertSet('saved', false)
            ->assertDispatched('toast');

        $this->assertTrue(Hash::check('senhaAtual123', $user->fresh()->password));
    }

    public function test_valida_nova_senha(): void
    {
        $this->userWithTwoFactorSession();

        Livewire::test(ChangePassword::class)
            ->set('currentPassword', 'senhaAtual123')
            ->set('password', '12345678')
            ->set('password_confirmation', '12345678')
            ->call('updatePassword')
            ->assertHasErrors(['password']);

        Livewire::test(ChangePassword::class)
            ->set('currentPassword', 'senhaAtual123')
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'OutraSenha123')
            ->call('updatePassword')
            ->assertHasErrors(['password']);

        Livewire::test(ChangePassword::class)
            ->set('currentPassword', 'senhaAtual123')
            ->set('password', 'senhaAtual123')
            ->set('password_confirmation', 'senhaAtual123')
            ->call('updatePassword')
            ->assertHasErrors(['password']);
    }

    public function test_limita_tentativas_com_senha_atual_incorreta(): void
    {
        $this->userWithTwoFactorSession();

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(ChangePassword::class)
                ->set('currentPassword', 'senhaErrada123')
                ->set('password', 'NovaSenha123')
                ->set('password_confirmation', 'NovaSenha123')
                ->call('updatePassword')
                ->assertHasErrors(['currentPassword']);
        }

        Livewire::test(ChangePassword::class)
            ->set('currentPassword', 'senhaAtual123')
            ->set('password', 'NovaSenha123')
            ->set('password_confirmation', 'NovaSenha123')
            ->call('updatePassword')
            ->assertHasErrors(['currentPassword'])
            ->assertDispatched('toast');
    }
}
