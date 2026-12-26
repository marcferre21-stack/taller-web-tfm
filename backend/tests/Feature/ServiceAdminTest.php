<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Administració del catàleg de serveis: només l'administrador, i sense perdre l'historial de cites. */
class ServiceAdminTest extends TestCase
{
    use RefreshDatabase;

    /** Inicia sessió com un usuari nou d'aquest rol (i oblida l'anterior: el guard de Sanctum desa l'usuari entre peticions). */
    private function staff(string $role): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken(User::factory()->create(['role' => $role])->createToken('t')->plainTextToken);
    }

    private function service(array $overrides = []): Service
    {
        return Service::create(array_merge([
            'slug' => 'canvi-oli', 'name' => 'Canvi oli', 'description' => 'Canvi d\'oli i de filtre del motor.',
            'vehicle_types' => ['cotxe', 'moto'], 'duration_minutes' => 45, 'active' => true,
        ], $overrides));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Alineació de direcció',
            'description' => 'Alineació de la direcció i revisió de la suspensió.',
            'duration_minutes' => 60,
            'vehicle_types' => ['cotxe'],
            'active' => true,
        ], $overrides);
    }

    private function appointmentFor(Service $service): Appointment
    {
        $customer = Customer::create(['name' => 'Anna Prova', 'email' => 'anna@example.com', 'phone' => '600123456']);
        $vehicle = Vehicle::create(['customer_id' => $customer->id, 'type' => 'cotxe', 'plate' => '1234 ABC', 'model' => 'Seat Ibiza']);

        return Appointment::create([
            'reference' => 'C-SRV00001', 'service_id' => $service->id,
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'date' => now()->addDays(20)->toDateString(), 'time' => '09:00',
            'status' => 'pending', 'privacy_accepted_at' => now(),
        ]);
    }

    public function test_sense_sessio_no_hi_ha_acces(): void
    {
        $this->getJson('/api/admin/services')->assertStatus(401);
        $this->postJson('/api/admin/services', $this->payload())->assertStatus(401);
    }

    public function test_un_mecanic_no_pot_gestionar_el_cataleg(): void
    {
        $service = $this->service();

        $this->staff('mecanic')->getJson('/api/admin/services')->assertStatus(403);
        $this->staff('mecanic')->postJson('/api/admin/services', $this->payload())->assertStatus(403);
        $this->staff('mecanic')->putJson("/api/admin/services/{$service->id}", $this->payload())->assertStatus(403);
        $this->staff('mecanic')->deleteJson("/api/admin/services/{$service->id}")->assertStatus(403);

        $this->assertDatabaseHas('services', ['id' => $service->id, 'name' => 'Canvi oli']);
    }

    public function test_l_administrador_veu_tots_els_serveis_tambe_els_inactius(): void
    {
        $actiu = $this->service();
        $inactiu = $this->service(['slug' => 'antic', 'name' => 'Servei antic', 'active' => false]);
        $this->appointmentFor($actiu);

        $res = $this->staff('admin')->getJson('/api/admin/services')->assertOk();

        $res->assertJsonCount(2, 'data');
        $res->assertJsonPath('data.0.id', $actiu->id);
        $res->assertJsonPath('data.0.appointments_count', 1);
        $res->assertJsonPath('data.1.id', $inactiu->id);
        $res->assertJsonPath('data.1.active', false);
        $res->assertJsonPath('data.1.appointments_count', 0);
    }

    public function test_crea_un_servei_amb_identificador_i_surt_al_web_public(): void
    {
        $res = $this->staff('admin')->postJson('/api/admin/services', $this->payload())->assertCreated();

        $res->assertJsonPath('data.slug', 'alineacio-de-direccio');
        $res->assertJsonPath('data.duration_minutes', 60);
        $res->assertJsonPath('data.vehicle_types', ['cotxe']);
        $this->assertDatabaseHas('services', ['slug' => 'alineacio-de-direccio', 'active' => true]);

        $this->getJson('/api/services')->assertOk()->assertJsonFragment(['slug' => 'alineacio-de-direccio']);
    }

    public function test_l_identificador_no_es_repeteix(): void
    {
        $this->service(['slug' => 'canvi-oli', 'name' => 'Canvi oli']);

        $this->staff('admin')->postJson('/api/admin/services', $this->payload(['name' => 'Canvi-oli']))
            ->assertCreated()
            ->assertJsonPath('data.slug', 'canvi-oli-2');
    }

    public function test_validacio_de_les_dades_del_servei(): void
    {
        $this->service();
        $admin = $this->staff('admin');

        $admin->postJson('/api/admin/services', $this->payload(['name' => 'Canvi oli']))
            ->assertStatus(422)->assertJsonValidationErrors('name');
        $admin->postJson('/api/admin/services', $this->payload(['name' => '']))
            ->assertStatus(422)->assertJsonValidationErrors('name');
        $admin->postJson('/api/admin/services', $this->payload(['description' => 'curt']))
            ->assertStatus(422)->assertJsonValidationErrors('description');
        $admin->postJson('/api/admin/services', $this->payload(['duration_minutes' => 5]))
            ->assertStatus(422)->assertJsonValidationErrors('duration_minutes');
        $admin->postJson('/api/admin/services', $this->payload(['duration_minutes' => 600]))
            ->assertStatus(422)->assertJsonValidationErrors('duration_minutes');
        $admin->postJson('/api/admin/services', $this->payload(['vehicle_types' => []]))
            ->assertStatus(422)->assertJsonValidationErrors('vehicle_types');
        $admin->postJson('/api/admin/services', $this->payload(['vehicle_types' => ['camio']]))
            ->assertStatus(422)->assertJsonValidationErrors('vehicle_types.0');
        $admin->postJson('/api/admin/services', $this->payload(['vehicle_types' => ['moto', 'moto']]))
            ->assertStatus(422)->assertJsonValidationErrors('vehicle_types.0');

        $this->assertSame(1, Service::count());
    }

    public function test_edita_un_servei_sense_canviar_l_identificador(): void
    {
        $service = $this->service();

        $this->staff('admin')->putJson("/api/admin/services/{$service->id}", $this->payload([
            'name' => 'Canvi d\'oli i filtres', 'duration_minutes' => 75, 'vehicle_types' => ['moto'],
        ]))->assertOk()->assertJsonPath('data.slug', 'canvi-oli');

        $service->refresh();
        $this->assertSame('Canvi d\'oli i filtres', $service->name);
        $this->assertSame(75, $service->duration_minutes);
        $this->assertSame(['moto'], $service->vehicle_types);
        $this->assertSame('canvi-oli', $service->slug);
    }

    public function test_pot_desar_un_servei_amb_el_seu_propi_nom(): void
    {
        $service = $this->service();

        $this->staff('admin')->putJson("/api/admin/services/{$service->id}", $this->payload(['name' => 'Canvi oli']))
            ->assertOk();
    }

    public function test_un_servei_desactivat_deixa_de_sortir_al_web_i_no_es_pot_reservar(): void
    {
        $service = $this->service();

        $this->staff('admin')->putJson("/api/admin/services/{$service->id}", $this->payload([
            'name' => 'Canvi oli', 'active' => false,
        ]))->assertOk()->assertJsonPath('data.active', false);

        $this->getJson('/api/services')->assertOk()->assertJsonMissing(['slug' => 'canvi-oli']);

        $this->postJson('/api/appointments', [
            'service_id' => $service->id, 'vehicle_type' => 'cotxe', 'plate' => '1234 ABC',
            'vehicle_model' => null, 'date' => now()->addDays(20)->toDateString(), 'time' => '09:00',
            'name' => 'Anna Prova', 'email' => 'anna@example.com', 'phone' => '600123456',
            'notes' => null, 'privacy_accepted' => true,
        ])->assertStatus(422)->assertJsonValidationErrors('service_id');
    }

    public function test_esborra_un_servei_sense_cites(): void
    {
        $service = $this->service();

        $this->staff('admin')->deleteJson("/api/admin/services/{$service->id}")
            ->assertOk()->assertJsonPath('data.ok', true);

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_no_s_esborra_un_servei_que_ja_te_cites(): void
    {
        $service = $this->service();
        $this->appointmentFor($service);

        $this->staff('admin')->deleteJson("/api/admin/services/{$service->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Aquest servei ja té cites i no es pot esborrar. Desactiva\'l perquè deixi de sortir al web.');

        $this->assertDatabaseHas('services', ['id' => $service->id]);
        $this->assertSame(1, Appointment::count());
    }
}
