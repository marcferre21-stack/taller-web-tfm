<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Gestió dels comptes del personal, inclòs el compte d'administració del tribunal. */
class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge(['role' => $role], $overrides));
    }

    /** Inicia sessió com aquest usuari (i oblida l'anterior: el guard de Sanctum desa l'usuari entre peticions). */
    private function login(User $user): static
    {
        return $this->bearer($user->createToken('t')->plainTextToken);
    }

    private function bearer(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Tribunal TFM',
            'email' => 'Tribunal@Taller.example ',
            'role' => 'admin',
            'password' => 'una-contrasenya-llarga-1',
        ], $overrides);
    }

    public function test_sense_sessio_no_hi_ha_acces(): void
    {
        $this->getJson('/api/admin/users')->assertStatus(401);
        $this->postJson('/api/admin/users', $this->payload())->assertStatus(401);
    }

    public function test_un_mecanic_no_pot_gestionar_comptes(): void
    {
        $mecanic = $this->user('mecanic');
        $altre = $this->user('mecanic');

        $this->login($mecanic)->getJson('/api/admin/users')->assertStatus(403);
        $this->login($mecanic)->postJson('/api/admin/users', $this->payload())->assertStatus(403);
        $this->login($mecanic)->putJson("/api/admin/users/{$altre->id}", $this->payload(['email' => 'x@example.com']))->assertStatus(403);
        $this->login($mecanic)->deleteJson("/api/admin/users/{$altre->id}")->assertStatus(403);

        $this->assertSame(2, User::count());
    }

    public function test_la_llista_marca_el_compte_actual_i_no_mostra_contrasenyes(): void
    {
        $admin = $this->user('admin', ['name' => 'Anna Admin']);
        $this->user('mecanic', ['name' => 'Berta Mecànica']);

        $res = $this->login($admin)->getJson('/api/admin/users')->assertOk();

        $res->assertJsonCount(2, 'data');
        $res->assertJsonPath('data.0.name', 'Anna Admin');
        $res->assertJsonPath('data.0.is_current', true);
        $res->assertJsonPath('data.1.is_current', false);
        $this->assertStringNotContainsString('password', $res->getContent());
    }

    public function test_crea_el_compte_del_tribunal_i_aquest_pot_entrar_al_panell(): void
    {
        $admin = $this->user('admin');

        $this->login($admin)->postJson('/api/admin/users', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.email', 'tribunal@taller.example')
            ->assertJsonPath('data.role', 'admin');

        $login = $this->postJson('/api/login', ['email' => 'tribunal@taller.example', 'password' => 'una-contrasenya-llarga-1'])
            ->assertOk()->assertJsonPath('data.user.role', 'admin');

        $this->bearer($login->json('data.token'))->getJson('/api/admin/appointments')->assertOk();
        $this->bearer($login->json('data.token'))->getJson('/api/admin/users')->assertOk();

        $this->assertNotSame('una-contrasenya-llarga-1', User::where('email', 'tribunal@taller.example')->value('password'));
    }

    public function test_un_compte_de_mecanic_no_gestiona_comptes_pero_si_el_panell(): void
    {
        $this->login($this->user('admin'))->postJson('/api/admin/users', $this->payload([
            'name' => 'Berta', 'email' => 'berta@taller.example', 'role' => 'mecanic',
        ]))->assertCreated();

        $login = $this->postJson('/api/login', ['email' => 'berta@taller.example', 'password' => 'una-contrasenya-llarga-1'])->assertOk();

        $this->bearer($login->json('data.token'))->getJson('/api/admin/appointments')->assertOk();
        $this->bearer($login->json('data.token'))->getJson('/api/admin/users')->assertStatus(403);
    }

    public function test_validacio_en_crear_un_compte(): void
    {
        $admin = $this->login($this->user('admin', ['email' => 'existent@taller.example']));

        $admin->postJson('/api/admin/users', $this->payload(['email' => 'existent@taller.example']))
            ->assertStatus(422)->assertJsonValidationErrors('email');
        $admin->postJson('/api/admin/users', $this->payload(['email' => 'no-es-un-correu']))
            ->assertStatus(422)->assertJsonValidationErrors('email');
        $admin->postJson('/api/admin/users', $this->payload(['password' => 'curta']))
            ->assertStatus(422)->assertJsonValidationErrors('password');
        $admin->postJson('/api/admin/users', $this->payload(['role' => 'client']))
            ->assertStatus(422)->assertJsonValidationErrors('role');
        $admin->postJson('/api/admin/users', $this->payload(['name' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('name');

        $this->assertSame(1, User::count());
    }

    public function test_edita_nom_correu_i_rol_sense_tocar_la_contrasenya(): void
    {
        $admin = $this->user('admin');
        $mecanic = $this->user('mecanic', ['password' => bcrypt('contrasenya-antiga-1')]);

        $this->login($admin)->putJson("/api/admin/users/{$mecanic->id}", [
            'name' => 'Berta Nova', 'email' => 'berta.nova@taller.example', 'role' => 'admin', 'password' => '',
        ])->assertOk()->assertJsonPath('data.role', 'admin');

        $mecanic->refresh();
        $this->assertSame('Berta Nova', $mecanic->name);
        $this->assertSame('berta.nova@taller.example', $mecanic->email);
        $this->assertSame('admin', $mecanic->role);
        $this->postJson('/api/login', ['email' => 'berta.nova@taller.example', 'password' => 'contrasenya-antiga-1'])->assertOk();
    }

    public function test_canviar_la_contrasenya_tanca_les_sessions_obertes_d_aquell_compte(): void
    {
        $admin = $this->user('admin');
        $mecanic = $this->user('mecanic', ['email' => 'berta@taller.example', 'password' => bcrypt('contrasenya-antiga-1')]);
        $mecanic->createToken('panell');
        $this->assertSame(1, $mecanic->tokens()->count());

        $this->login($admin)->putJson("/api/admin/users/{$mecanic->id}", [
            'name' => $mecanic->name, 'email' => 'berta@taller.example', 'role' => 'mecanic', 'password' => 'contrasenya-nova-123',
        ])->assertOk();

        $this->assertSame(0, $mecanic->tokens()->count());
        $this->postJson('/api/login', ['email' => 'berta@taller.example', 'password' => 'contrasenya-antiga-1'])->assertStatus(422);
        $this->postJson('/api/login', ['email' => 'berta@taller.example', 'password' => 'contrasenya-nova-123'])->assertOk();
    }

    public function test_l_administrador_pot_canviar_la_propia_contrasenya_sense_perdre_la_sessio(): void
    {
        $admin = $this->user('admin', ['email' => 'admin@taller.example']);
        $token = $admin->createToken('t')->plainTextToken;
        $admin->createToken('altra-sessio');

        $this->bearer($token)->putJson("/api/admin/users/{$admin->id}", [
            'name' => $admin->name, 'email' => 'admin@taller.example', 'role' => 'admin', 'password' => 'contrasenya-nova-123',
        ])->assertOk();

        $this->assertSame(1, $admin->tokens()->count());
        $this->bearer($token)->getJson('/api/admin/users')->assertOk();
    }

    public function test_no_es_pot_canviar_el_propi_rol(): void
    {
        $admin = $this->user('admin', ['email' => 'admin@taller.example']);

        $this->login($admin)->putJson("/api/admin/users/{$admin->id}", [
            'name' => $admin->name, 'email' => 'admin@taller.example', 'role' => 'mecanic',
        ])->assertStatus(422)->assertJsonValidationErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_el_correu_no_es_pot_repetir_en_editar(): void
    {
        $admin = $this->user('admin');
        $this->user('mecanic', ['email' => 'berta@taller.example']);
        $altre = $this->user('mecanic', ['email' => 'carles@taller.example']);

        $this->login($admin)->putJson("/api/admin/users/{$altre->id}", [
            'name' => 'Carles', 'email' => 'berta@taller.example', 'role' => 'mecanic',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_esborra_un_compte_i_les_seves_sessions(): void
    {
        $admin = $this->user('admin');
        $mecanic = $this->user('mecanic');
        $mecanic->createToken('panell');

        $this->login($admin)->deleteJson("/api/admin/users/{$mecanic->id}")->assertOk()->assertJsonPath('data.ok', true);

        $this->assertDatabaseMissing('users', ['id' => $mecanic->id]);
        $this->assertDatabaseCount('personal_access_tokens', 1); // només el de l'administrador d'aquesta prova
    }

    public function test_no_es_pot_esborrar_el_propi_compte(): void
    {
        $admin = $this->user('admin');

        $this->login($admin)->deleteJson("/api/admin/users/{$admin->id}")
            ->assertStatus(422)->assertJsonPath('message', 'No pots esborrar el teu propi compte.');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
