<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Proves del model de dades: relacions entre clients, vehicles, cites i usuaris. */
class CustomerVehicleTest extends TestCase
{
    use RefreshDatabase;

    private function service(): Service
    {
        return Service::create([
            'slug' => 'pneumatics', 'name' => 'Pneumàtics', 'description' => 'x',
            'vehicle_types' => ['cotxe', 'moto'], 'duration_minutes' => 60, 'active' => true,
        ]);
    }

    private function day(int $offset = 0): string
    {
        $date = CarbonImmutable::tomorrow();
        while ($date->isWeekend()) {
            $date = $date->addDay();
        }

        return $date->addWeekdays($offset)->toDateString();
    }

    private function book(Service $service, array $overrides = [])
    {
        return $this->postJson('/api/appointments', array_merge([
            'service_id' => $service->id, 'vehicle_type' => 'cotxe', 'plate' => '1234 ABC',
            'vehicle_model' => 'Seat Ibiza', 'date' => $this->day(), 'time' => '09:00',
            'name' => 'Anna Prova', 'email' => 'anna@example.com', 'phone' => '600123456',
            'privacy_accepted' => true,
        ], $overrides));
    }

    private function token(string $role): string
    {
        return User::factory()->create(['role' => $role])->createToken('t')->plainTextToken;
    }

    public function test_una_cita_enllaca_client_vehicle_i_servei(): void
    {
        $service = $this->service();
        $this->book($service)->assertCreated();

        $appointment = Appointment::with(['customer', 'vehicle', 'service'])->first();

        $this->assertSame('anna@example.com', $appointment->customer->email);
        $this->assertSame('1234 ABC', $appointment->vehicle->plate);
        $this->assertSame($appointment->customer->id, $appointment->vehicle->customer_id);
        $this->assertSame($service->id, $appointment->service->id);
    }

    public function test_el_mateix_client_i_vehicle_es_reutilitzen(): void
    {
        $service = $this->service();
        $this->book($service)->assertCreated();
        $this->book($service, ['date' => $this->day(1), 'name' => 'Anna P. Nova'])->assertCreated();

        $this->assertSame(1, Customer::count());
        $this->assertSame(1, Vehicle::count());
        $this->assertSame(2, Appointment::count());
        $this->assertSame('Anna P. Nova', Customer::first()->name);
    }

    public function test_un_client_pot_tenir_diversos_vehicles(): void
    {
        $service = $this->service();
        $this->book($service)->assertCreated();
        $this->book($service, ['date' => $this->day(1), 'plate' => '9999 ZZZ', 'vehicle_type' => 'moto'])->assertCreated();

        $this->assertSame(1, Customer::count());
        $this->assertSame(2, Customer::first()->vehicles()->count());
    }

    public function test_un_vehicle_canvia_de_propietari_si_es_reserva_amb_un_altre_correu(): void
    {
        $service = $this->service();
        $this->book($service)->assertCreated();
        $this->book($service, ['date' => $this->day(1), 'email' => 'bernat@example.com', 'name' => 'Bernat'])->assertCreated();

        $this->assertSame(2, Customer::count());
        $this->assertSame(1, Vehicle::count());
        $this->assertSame('bernat@example.com', Vehicle::first()->customer->email);
    }

    public function test_el_personal_llista_i_cerca_clients_amb_vehicles(): void
    {
        $service = $this->service();
        $this->book($service)->assertCreated();
        $this->book($service, ['time' => '09:30', 'email' => 'pau@example.com', 'name' => 'Pau', 'plate' => '5555 KKK'])->assertCreated();
        $token = $this->token('mecanic');

        $this->withToken($token)->getJson('/api/admin/customers')
            ->assertOk()->assertJsonCount(2, 'data');

        $this->withToken($token)->getJson('/api/admin/customers?q=5555')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Pau')
            ->assertJsonPath('data.0.vehicles.0.plate', '5555 KKK');
    }

    public function test_fitxa_del_client_amb_historial_de_cites(): void
    {
        $this->book($this->service())->assertCreated();
        $customer = Customer::first();

        $this->withToken($this->token('admin'))->getJson('/api/admin/customers/'.$customer->id)
            ->assertOk()
            ->assertJsonPath('data.email', 'anna@example.com')
            ->assertJsonPath('data.appointments.0.plate', '1234 ABC')
            ->assertJsonPath('data.appointments.0.service', 'Pneumàtics');
    }

    public function test_nomes_l_administrador_pot_esborrar_un_client(): void
    {
        $this->book($this->service())->assertCreated();
        $customer = Customer::first();

        $this->withToken($this->token('mecanic'))->deleteJson('/api/admin/customers/'.$customer->id)
            ->assertStatus(403);
        $this->assertSame(1, Customer::count());

        // Sanctum recorda l'usuari dins del mateix test: cal oblidar-lo per canviar de rol.
        $this->app['auth']->forgetGuards();

        $this->withToken($this->token('admin'))->deleteJson('/api/admin/customers/'.$customer->id)
            ->assertOk();

        // El dret de supressió esborra també els vehicles i les cites del client.
        $this->assertSame(0, Customer::count());
        $this->assertSame(0, Vehicle::count());
        $this->assertSame(0, Appointment::count());
    }

    public function test_les_dades_del_client_son_obligatories_i_no_s_aixequen_a_la_cita(): void
    {
        $this->book($this->service(), ['email' => ''])->assertStatus(422)->assertJsonValidationErrors('email');
        $this->assertSame(0, Customer::count());
    }
}
