<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'password' => bcrypt('secret-123')]);
    }

    private function appointment(): Appointment
    {
        $service = Service::create([
            'slug' => 'pneumatics', 'name' => 'Pneumàtics', 'description' => 'x',
            'vehicle_types' => ['cotxe'], 'duration_minutes' => 60, 'active' => true,
        ]);

        return Appointment::create([
            'reference' => 'C-TEST0001', 'service_id' => $service->id, 'vehicle_type' => 'cotxe',
            'plate' => '1234 ABC', 'date' => now()->addDay()->toDateString(), 'time' => '09:00',
            'name' => 'Anna Prova', 'email' => 'anna@example.com', 'phone' => '600123456',
            'status' => 'pending', 'privacy_accepted_at' => now(),
        ]);
    }

    public function test_login_retorna_token_amb_credencials_correctes(): void
    {
        $user = $this->user('admin');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret-123'])
            ->assertOk()
            ->assertJsonPath('data.user.role', 'admin')
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_login_rebutja_contrasenya_incorrecta(): void
    {
        $user = $this->user('admin');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_panell_requereix_autenticacio(): void
    {
        $this->getJson('/api/admin/appointments')->assertStatus(401);
    }

    public function test_un_client_no_pot_accedir_al_panell(): void
    {
        $token = $this->user('client')->createToken('t')->plainTextToken;

        $this->withToken($token)->getJson('/api/admin/appointments')->assertStatus(403);
    }

    public function test_administrador_llista_i_canvia_estat(): void
    {
        $a = $this->appointment();
        $token = $this->user('admin')->createToken('t')->plainTextToken;

        $this->withToken($token)->getJson('/api/admin/appointments')
            ->assertOk()
            ->assertJsonPath('data.0.reference', 'C-TEST0001')
            ->assertJsonPath('data.0.service.name', 'Pneumàtics');

        $this->withToken($token)->patchJson('/api/admin/appointments/'.$a->id, ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertSame('confirmed', $a->fresh()->status);
    }

    public function test_estat_invalid_es_rebutjat(): void
    {
        $a = $this->appointment();
        $token = $this->user('admin')->createToken('t')->plainTextToken;

        $this->withToken($token)->patchJson('/api/admin/appointments/'.$a->id, ['status' => 'inventat'])
            ->assertStatus(422);
    }

    public function test_logout_revoca_el_token(): void
    {
        $user = $this->user('admin');
        $token = $user->createToken('t')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }
}
