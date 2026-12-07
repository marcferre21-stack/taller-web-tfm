<?php

namespace Tests\Feature;

use App\Mail\AppointmentReceived;
use App\Mail\AppointmentStatusChanged;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * El personal del taller crea cites, clients i pressupostos: client i vehicle es trien
 * entre els existents o es creen en el moment.
 */
class StaffCreationTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;
    private Customer $customer;
    private Vehicle $vehicle;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = Service::create([
            'slug' => 'pneumatics', 'name' => 'Pneumàtics', 'description' => 'x',
            'vehicle_types' => ['cotxe', 'moto'], 'duration_minutes' => 60, 'active' => true,
        ]);
        $this->customer = Customer::create(['name' => 'Anna Prova', 'email' => 'anna@example.com', 'phone' => '600123456']);
        $this->vehicle = Vehicle::create(['customer_id' => $this->customer->id, 'type' => 'cotxe', 'plate' => '1234 ABC', 'model' => 'Seat Ibiza']);
        $this->user = User::factory()->create(['role' => 'mecanic', 'name' => 'Mecànic Prova']);
    }

    private function staff(): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($this->user->createToken('t')->plainTextToken);
    }

    /** Dia laborable a partir de demà: el personal hi pot reservar encara que el públic no. */
    private function soon(): CarbonImmutable
    {
        $d = CarbonImmutable::tomorrow();
        while ($d->isWeekend()) {
            $d = $d->addDay();
        }

        return $d;
    }

    private function newPerson(array $customer = [], array $vehicle = []): array
    {
        return [
            'new_customer' => array_merge(['name' => 'Joan Nou', 'email' => 'Joan@Example.com', 'phone' => '611222333'], $customer),
            'new_vehicle' => array_merge(['type' => 'moto', 'plate' => 'b 5555 xy', 'model' => 'Yamaha MT-07'], $vehicle),
        ];
    }

    private function appointment(array $who, array $overrides = []): array
    {
        return array_merge([
            'service_id' => $this->service->id,
            'date' => $this->soon()->toDateString(),
            'time' => '09:00',
            'notes' => 'Truca per telèfon',
        ], $who, $overrides);
    }

    private function existing(): array
    {
        return ['customer_id' => $this->customer->id, 'vehicle_id' => $this->vehicle->id];
    }

    // ----- Cites -----

    public function test_les_cites_i_els_clients_nous_exigeixen_personal(): void
    {
        $this->postJson('/api/admin/appointments', $this->appointment($this->existing()))->assertStatus(401);
        $this->postJson('/api/admin/customers', ['name' => 'X'])->assertStatus(401);

        $token = User::factory()->create(['role' => 'user'])->createToken('t')->plainTextToken;
        $this->withToken($token)->postJson('/api/admin/appointments', $this->appointment($this->existing()))->assertStatus(403);
    }

    public function test_crea_una_cita_per_a_un_client_i_vehicle_existents(): void
    {
        Mail::fake();

        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing()))
            ->assertCreated()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.email', 'anna@example.com')
            ->assertJsonPath('data.plate', '1234 ABC')
            ->assertJsonPath('data.managed_by', 'Mecànic Prova');

        $a = Appointment::first();
        $this->assertNull($a->privacy_accepted_at);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('vehicles', 1);
        Mail::assertSent(AppointmentStatusChanged::class, fn ($m) => $m->hasTo('anna@example.com'));
    }

    public function test_crea_una_cita_amb_client_i_vehicle_nous(): void
    {
        Mail::fake();

        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->newPerson()))
            ->assertCreated()
            ->assertJsonPath('data.name', 'Joan Nou')
            ->assertJsonPath('data.email', 'joan@example.com')
            ->assertJsonPath('data.plate', 'B 5555 XY')
            ->assertJsonPath('data.vehicle_type', 'moto');

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseHas('vehicles', ['plate' => 'B 5555 XY', 'type' => 'moto', 'model' => 'Yamaha MT-07']);
        $this->assertSame(Customer::where('email', 'joan@example.com')->value('id'), Vehicle::where('plate', 'B 5555 XY')->value('customer_id'));
        Mail::assertSent(AppointmentStatusChanged::class, fn ($m) => $m->hasTo('joan@example.com'));
    }

    public function test_client_existent_amb_vehicle_nou(): void
    {
        $this->staff()->postJson('/api/admin/appointments', $this->appointment([
            'customer_id' => $this->customer->id,
            'new_vehicle' => ['type' => 'moto', 'plate' => '9999 ZZZ'],
        ]))->assertCreated()->assertJsonPath('data.customer_id', $this->customer->id);

        $this->assertDatabaseCount('customers', 1);
        $this->assertSame($this->customer->id, Vehicle::where('plate', '9999 ZZZ')->value('customer_id'));
    }

    public function test_estat_inicial_i_avis_per_correu(): void
    {
        Mail::fake();

        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing(), ['status' => 'pending']))
            ->assertCreated()->assertJsonPath('data.status', 'pending');
        Mail::assertSent(AppointmentReceived::class);
        Mail::assertNotSent(AppointmentStatusChanged::class);

        Mail::fake();
        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing(), ['time' => '10:00', 'notify_customer' => false]))
            ->assertCreated();
        Mail::assertNothingSent();

        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing(), ['time' => '10:30', 'status' => 'done']))
            ->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_el_personal_pot_reservar_dins_dels_12_dies_pero_el_public_no(): void
    {
        $date = $this->soon()->toDateString();

        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing()))->assertCreated();

        $this->postJson('/api/appointments', [
            'service_id' => $this->service->id, 'vehicle_type' => 'cotxe', 'plate' => '7777 AAA', 'date' => $date, 'time' => '10:00',
            'name' => 'Client Web', 'email' => 'web@example.com', 'phone' => '600000000', 'privacy_accepted' => true,
        ])->assertStatus(422)->assertJsonValidationErrors('date');
    }

    public function test_disponibilitat_del_personal(): void
    {
        $date = $this->soon()->toDateString();
        $query = '?' . http_build_query(['date' => $date, 'service_id' => $this->service->id]);

        $this->staff()->getJson('/api/admin/availability' . $query)
            ->assertOk()->assertJsonFragment(['time' => '08:30', 'available' => true]);

        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing(), ['time' => '08:30']))->assertCreated();
        $this->staff()->getJson('/api/admin/availability' . $query)
            ->assertOk()->assertJsonFragment(['time' => '08:30', 'available' => false]);

        // L'endpoint públic continua tancat per a aquesta data.
        $this->getJson('/api/availability' . $query)->assertOk()->assertJsonPath('slots', []);
    }

    public function test_no_es_pot_reservar_en_el_passat_en_cap_de_setmana_ni_fora_d_horari(): void
    {
        $yesterday = CarbonImmutable::yesterday();
        while ($yesterday->isWeekend()) {
            $yesterday = $yesterday->subDay();
        }
        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing(), ['date' => $yesterday->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors('date');

        $saturday = $this->soon()->next(CarbonImmutable::SATURDAY);
        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing(), ['date' => $saturday->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors('date');

        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing(), ['time' => '14:00']))
            ->assertStatus(422)->assertJsonValidationErrors('time');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_franja_ocupada_no_deixa_cap_client_nou_a_mitges(): void
    {
        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing()))->assertCreated();

        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->newPerson()))
            ->assertStatus(422)->assertJsonValidationErrors('time');

        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('vehicles', 1);
    }

    public function test_client_nou_amb_correu_o_matricula_repetits(): void
    {
        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->newPerson(['email' => 'ANNA@example.com'])))
            ->assertStatus(422)->assertJsonValidationErrors('new_customer.email');

        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->newPerson([], ['plate' => '1234 abc'])))
            ->assertStatus(422)->assertJsonValidationErrors('new_vehicle.plate');

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_cal_triar_o_crear_client_i_vehicle_pero_no_les_dues_coses(): void
    {
        // Cap client.
        $this->staff()->postJson('/api/admin/appointments', $this->appointment(['vehicle_id' => $this->vehicle->id]))
            ->assertStatus(422)->assertJsonValidationErrors('customer_id');

        // Cap vehicle.
        $this->staff()->postJson('/api/admin/appointments', $this->appointment(['customer_id' => $this->customer->id]))
            ->assertStatus(422)->assertJsonValidationErrors('vehicle_id');

        // Client existent i nou alhora.
        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->existing() + ['new_customer' => $this->newPerson()['new_customer']]))
            ->assertStatus(422)->assertJsonValidationErrors('new_customer');

        // Client nou amb un vehicle que ja existeix.
        $this->staff()->postJson('/api/admin/appointments', $this->appointment([
            'new_customer' => $this->newPerson()['new_customer'], 'vehicle_id' => $this->vehicle->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('vehicle_id');

        // Camps del client nou a mig omplir.
        $this->staff()->postJson('/api/admin/appointments', $this->appointment($this->newPerson(['name' => '', 'phone' => ''])))
            ->assertStatus(422)->assertJsonValidationErrors(['new_customer.name', 'new_customer.phone']);

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_el_vehicle_ha_de_ser_del_client_triat(): void
    {
        $other = Customer::create(['name' => 'Pere Altre', 'email' => 'pere@example.com', 'phone' => '622333444']);
        $otherVehicle = Vehicle::create(['customer_id' => $other->id, 'type' => 'cotxe', 'plate' => '4321 CBA']);

        $this->staff()->postJson('/api/admin/appointments', $this->appointment(['customer_id' => $this->customer->id, 'vehicle_id' => $otherVehicle->id]))
            ->assertStatus(422)->assertJsonValidationErrors('vehicle_id');
    }

    // ----- Clients -----

    public function test_dona_d_alta_un_client_amb_un_vehicle(): void
    {
        $this->staff()->postJson('/api/admin/customers', [
            'name' => ' Marta Nova ', 'email' => 'Marta@Example.com', 'phone' => '633444555',
            'vehicle' => ['type' => 'cotxe', 'plate' => ' 2468 kmn ', 'model' => 'Renault Clio'],
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Marta Nova')
            ->assertJsonPath('data.email', 'marta@example.com')
            ->assertJsonPath('data.appointments_count', 0)
            ->assertJsonPath('data.vehicles.0.plate', '2468 KMN');

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseHas('vehicles', ['plate' => '2468 KMN', 'model' => 'Renault Clio']);
    }

    public function test_dona_d_alta_un_client_sense_vehicle(): void
    {
        $this->staff()->postJson('/api/admin/customers', ['name' => 'Marta Nova', 'email' => 'marta@example.com', 'phone' => '633444555'])
            ->assertCreated()->assertJsonCount(0, 'data.vehicles');

        $this->assertDatabaseCount('vehicles', 1);
    }

    public function test_alta_de_client_valida_correu_unic_i_vehicle_complet(): void
    {
        $this->staff()->postJson('/api/admin/customers', ['name' => 'Altra Anna', 'email' => 'anna@example.com', 'phone' => '633444555'])
            ->assertStatus(422)->assertJsonValidationErrors('email');

        $this->staff()->postJson('/api/admin/customers', ['name' => 'Marta', 'email' => 'marta@example.com', 'phone' => '633444555', 'vehicle' => ['model' => 'Clio']])
            ->assertStatus(422)->assertJsonValidationErrors(['vehicle.type', 'vehicle.plate']);

        $this->staff()->postJson('/api/admin/customers', ['name' => 'Marta', 'email' => 'marta@example.com', 'phone' => '633444555', 'vehicle' => ['type' => 'cotxe', 'plate' => '1234 abc']])
            ->assertStatus(422)->assertJsonValidationErrors('vehicle.plate');

        $this->assertDatabaseCount('customers', 1);
    }

    // ----- Pressupostos -----

    private function quote(array $who, array $overrides = []): array
    {
        return array_merge($who, [
            'lines' => [['kind' => 'labour', 'description' => 'Revisió', 'quantity' => 1, 'unit_price' => 50]],
        ], $overrides);
    }

    public function test_pressupost_amb_client_i_vehicle_nous(): void
    {
        $this->staff()->postJson('/api/admin/quotes', $this->quote($this->newPerson()))
            ->assertCreated()
            ->assertJsonPath('data.customer.email', 'joan@example.com')
            ->assertJsonPath('data.vehicle.plate', 'B 5555 XY')
            ->assertJsonPath('data.status', 'draft');

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseCount('quotes', 1);
    }

    public function test_pressupost_amb_client_existent_i_vehicle_nou(): void
    {
        $this->staff()->postJson('/api/admin/quotes', $this->quote([
            'customer_id' => $this->customer->id, 'new_vehicle' => ['type' => 'moto', 'plate' => '1111 BBB'],
        ]))->assertCreated()->assertJsonPath('data.customer.id', $this->customer->id)->assertJsonPath('data.vehicle.plate', '1111 BBB');

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('vehicles', 2);
    }

    public function test_pressupost_rebutja_combinacions_incoherents_sense_deixar_dades(): void
    {
        $this->staff()->postJson('/api/admin/quotes', $this->quote(['vehicle_id' => $this->vehicle->id]))
            ->assertStatus(422)->assertJsonValidationErrors('customer_id');

        $this->staff()->postJson('/api/admin/quotes', $this->quote(['new_customer' => $this->newPerson()['new_customer']]))
            ->assertStatus(422)->assertJsonValidationErrors('vehicle_id');

        $this->staff()->postJson('/api/admin/quotes', $this->quote($this->newPerson(['email' => 'anna@example.com'])))
            ->assertStatus(422)->assertJsonValidationErrors('new_customer.email');

        // La cita és d'un altre client: es desfà el client nou que s'estava creant.
        $appointment = Appointment::create([
            'reference' => 'C-TEST0001', 'service_id' => $this->service->id, 'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id, 'date' => $this->soon()->toDateString(), 'time' => '09:00', 'status' => 'pending',
        ]);
        $this->staff()->postJson('/api/admin/quotes', $this->quote($this->newPerson(), ['appointment_id' => $appointment->id]))
            ->assertStatus(422)->assertJsonValidationErrors('appointment_id');

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('vehicles', 1);
        $this->assertDatabaseCount('quotes', 0);
    }

    public function test_un_esborrany_es_pot_reassignar_a_un_client_nou(): void
    {
        $id = $this->staff()->postJson('/api/admin/quotes', $this->quote($this->existing()))->assertCreated()->json('data.id');

        $this->staff()->putJson("/api/admin/quotes/$id", $this->quote($this->newPerson()))
            ->assertOk()->assertJsonPath('data.customer.email', 'joan@example.com');

        $this->assertSame(Quote::find($id)->customer_id, Customer::where('email', 'joan@example.com')->value('id'));
    }
}
