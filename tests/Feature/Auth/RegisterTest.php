<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_de_cadastro_e_exibida_com_layout_tailwind(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSeeLivewire(Register::class)
            ->assertDontSee('adminlte.min.css');
    }

    public function test_pagina_de_login_usa_layout_tailwind_sem_adminlte(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeLivewire(Login::class)
            ->assertDontSee('adminlte.min.css');
    }

    public function test_cadastro_cria_usuario_inativo_sem_autenticar(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Maria Souza')
            ->set('email', 'maria@example.com')
            ->set('password', 'SenhaForte123')
            ->set('password_confirmation', 'SenhaForte123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $user = User::where('email', 'maria@example.com')->firstOrFail();

        $this->assertSame('Maria Souza', $user->name);
        $this->assertSame(0, (int) $user->status);
        $this->assertTrue(Hash::check('SenhaForte123', $user->password));
        $this->assertSame('success', session('toast.type'));
    }

    public function test_valida_dados_do_cadastro(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Jo')
            ->set('email', 'email-invalido')
            ->set('password', '12345678')
            ->set('password_confirmation', '12345678')
            ->call('register')
            ->assertHasErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_nao_permite_email_duplicado(): void
    {
        User::factory()->create(['email' => 'existente@example.com']);

        Livewire::test(Register::class)
            ->set('name', 'Maria Souza')
            ->set('email', 'existente@example.com')
            ->set('password', 'SenhaForte123')
            ->set('password_confirmation', 'SenhaForte123')
            ->call('register')
            ->assertHasErrors(['email' => 'unique']);

        $this->assertDatabaseCount('users', 1);
    }
}
