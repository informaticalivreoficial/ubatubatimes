<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard\Settings;
use App\Models\Config;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_de_logo_salva_no_disco_padrao(): void
    {
        $config = Config::create([
            'app_name' => 'Ubatuba Times',
        ]);

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $user = User::factory()->create(['status' => 1]);
        $user->assignRole('super-admin');
        $this->actingAs($user);

        config(['filesystems.default' => 'r2']);
        Storage::fake('r2');
        Storage::fake('local');

        Livewire::test(Settings::class)
            ->set('logo', UploadedFile::fake()->create('logo.png', 10, 'image/png'))
            ->assertHasNoErrors();

        Storage::disk('r2')->assertExists('config/logo.png');
        Storage::disk('local')->assertMissing('config/logo.png');

        $this->assertSame('config/logo.png', $config->fresh()->logo);
    }
}
