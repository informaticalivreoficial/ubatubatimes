<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Settings;
use App\Livewire\Dashboard\Sitemap\SitemapGenerator;
use App\Models\Config;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsAndSitemapTest extends TestCase
{
    use RefreshDatabase;

    private function makeConfig(array $attributes = []): Config
    {
        return Config::create(array_merge([
            'app_name' => 'Ubatuba Times',
            'domain' => 'https://www.ubatubatimes.com.br',
        ], $attributes));
    }

    private function actingAsSuperAdmin(): User
    {
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $user = User::factory()->create(['status' => 1]);
        $user->assignRole('super-admin');
        $this->actingAs($user);

        return $user;
    }

    public function test_atualiza_configuracoes_gerais(): void
    {
        $this->makeConfig(['metatags' => 'ubatuba, praia']);

        $this->actingAsSuperAdmin();

        Livewire::test(Settings::class)
            ->set('configData.app_name', 'Ubatuba Times Novo')
            ->set('configData.information', 'Portal de notícias')
            ->set('configData.phone', '(12) 3832-1234')
            ->set('tags', ['ubatuba', 'litoral'])
            ->call('update')
            ->assertHasNoErrors()
            ->assertDispatched('atualizado');

        $config = Config::find(1);

        $this->assertSame('Ubatuba Times Novo', $config->app_name);
        $this->assertSame('Portal de notícias', $config->information);
        $this->assertSame('(12) 3832-1234', $config->phone);
        $this->assertSame('ubatuba,litoral', $config->metatags);
    }

    public function test_valida_nome_do_site_obrigatorio(): void
    {
        $this->makeConfig();
        $this->actingAsSuperAdmin();

        Livewire::test(Settings::class)
            ->set('configData.app_name', '')
            ->call('update')
            ->assertHasErrors(['configData.app_name']);
    }

    public function test_upload_de_logo_admin_salva_ao_atualizar(): void
    {
        $config = $this->makeConfig();
        $this->actingAsSuperAdmin();

        config(['filesystems.default' => 'r2']);
        Storage::fake('r2');
        Storage::fake('local');

        Livewire::test(Settings::class)
            ->set('logo_admin', UploadedFile::fake()->create('admin.png', 10, 'image/png'))
            ->call('update')
            ->assertHasNoErrors();

        Storage::disk('r2')->assertExists('config/logo_admin.png');
        $this->assertSame('config/logo_admin.png', $config->fresh()->logo_admin);
    }

    public function test_sitemap_exibe_informacoes_e_gera_arquivo(): void
    {
        $sitemapPath = public_path('sitemap.xml');
        $originalContent = file_exists($sitemapPath) ? file_get_contents($sitemapPath) : null;

        try {
            file_put_contents($sitemapPath, '<?xml version="1.0" encoding="UTF-8"?><urlset><url><loc>https://example.com</loc></url></urlset>');

            Artisan::shouldReceive('call')
                ->once()
                ->with('sitemap:generate')
                ->andReturn(0);

            Livewire::test(SitemapGenerator::class)
                ->assertSet('totalUrls', 1)
                ->assertSee('Total de URLs')
                ->call('generate')
                ->assertDispatched('toast');
        } finally {
            if ($originalContent !== null) {
                file_put_contents($sitemapPath, $originalContent);
            } elseif (file_exists($sitemapPath)) {
                @unlink($sitemapPath);
            }
        }
    }

    public function test_substitui_logo_admin_existente(): void
    {
        $this->actingAsSuperAdmin();

        config(['filesystems.default' => 'r2']);
        Storage::fake('r2');
        Storage::fake('local');
        Storage::disk('r2')->put('config/logo_admin.png', 'old');

        $config = $this->makeConfig(['logo_admin' => 'config/logo_admin.png']);

        Livewire::test(Settings::class)
            ->set('logo_admin', UploadedFile::fake()->create('novo.png', 10, 'image/png'))
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame('config/logo_admin.png', $config->fresh()->logo_admin);
    }
}
