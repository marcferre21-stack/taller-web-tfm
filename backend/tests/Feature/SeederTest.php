<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** El seeder no pot deixar comptes amb contrasenya coneguda en producció. */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_en_desenvolupament_crea_els_comptes_de_proves(): void
    {
        $this->seed();

        $this->assertSame('admin', User::where('email', 'admin@taller.example')->value('role'));
        $this->assertSame('mecanic', User::where('email', 'mecanic@taller.example')->value('role'));
    }

    public function test_en_produccio_sense_contrasenya_no_es_crea_cap_compte(): void
    {
        $this->app['env'] = 'production';
        config(['taller.seed.admin_password' => null, 'taller.seed.mecanic_password' => null]);

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('services', 4);   // els serveis sí que es carreguen
    }

    public function test_en_produccio_usa_la_contrasenya_de_l_entorn(): void
    {
        $this->app['env'] = 'production';
        config([
            'taller.seed.admin_email' => 'tribunal@example.com',
            'taller.seed.admin_password' => 'clau-llarga-i-unica-123',
            'taller.seed.mecanic_password' => null,
        ]);

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $admin = User::where('email', 'tribunal@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('clau-llarga-i-unica-123', $admin->password));
        $this->assertDatabaseCount('users', 1);
    }
}
