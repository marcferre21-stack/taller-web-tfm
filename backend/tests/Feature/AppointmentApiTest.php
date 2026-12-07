<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentApiTest extends TestCase
{
    use RefreshDatabase;

    private function service(): Service
    {
        return Service::create([
            'slug' => 'pneumatics',
            'name' => 'Pneumàtics',
            'description' => 'Canvi de pneumàtics',
            'vehicle_types' => ['cotxe', 'moto'],
            'duration_minutes' => 60,
            'active' => true,
        ]);
    }

    /** Primer dia laborable en què es pot demanar cita (12 dies naturals d'antelació). */
    private function nextWorkingDay(): CarbonImmutable
    {
        return $this->firstBookableDay();
    }

    private function payload(Service $service, array $overrides = []): array
    {
        return array_merge([
            'service_id' => $service->id,
            'vehicle_type' => 'cotxe',
            'plate' => '1234 ABC',
            'vehicle_model' => 'Seat Ibiza',
            'date' => $this->nextWorkingDay()->toDateString(),
            'time' => '09:00',
            'name' => 'Anna Prova',
            'email' => 'anna@example.com',
            'phone' => '600123456',
            'notes' => null,
            'privacy_accepted' => true,
        ], $overrides);
    }

    public function test_llista_serveis_actius(): void
    {
        $this->service();

        $this->getJson('/api/services')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'pneumatics');
    }

    public function test_disponibilitat_retorna_franges_en_dia_laborable(): void
    {
        $service = $this->service();

        $response = $this->getJson('/api/availability?' . http_build_query([
            'date' => $this->nextWorkingDay()->toDateString(),
            'service_id' => $service->id,
        ]));

        $response->assertOk()
            ->assertJsonFragment(['time' => '08:30', 'available' => true])
            ->assertJsonMissing(['time' => '13:00']);
    }

    public function test_cap_franja_en_cap_de_setmana(): void
    {
        $service = $this->service();
        $saturday = $this->firstBookableDay()->next(CarbonImmutable::SATURDAY);

        $this->getJson('/api/availability?' . http_build_query([
            'date' => $saturday->toDateString(),
            'service_id' => $service->id,
        ]))->assertOk()->assertJsonPath('slots', []);
    }

    public function test_crea_una_cita(): void
    {
        $service = $this->service();

        $this->postJson('/api/appointments', $this->payload($service))
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonStructure(['data' => ['id', 'reference', 'date', 'time', 'status']]);

        $this->assertDatabaseHas('customers', ['email' => 'anna@example.com', 'name' => 'Anna Prova']);
        $this->assertDatabaseHas('vehicles', ['plate' => '1234 ABC', 'type' => 'cotxe']);
        $this->assertDatabaseHas('appointments', ['time' => '09:00', 'status' => 'pending']);
    }

    public function test_no_permet_dues_cites_a_la_mateixa_franja(): void
    {
        $service = $this->service();

        $this->postJson('/api/appointments', $this->payload($service))->assertCreated();

        $this->postJson('/api/appointments', $this->payload($service, ['email' => 'altra@example.com']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('time');

        $this->assertSame(1, Appointment::count());
    }

    public function test_una_franja_cancellada_es_pot_tornar_a_reservar(): void
    {
        $service = $this->service();

        $this->postJson('/api/appointments', $this->payload($service))->assertCreated();
        Appointment::query()->update(['status' => Appointment::STATUS_CANCELLED]);

        $this->postJson('/api/appointments', $this->payload($service))->assertCreated();
    }

    public function test_exigeix_acceptar_la_privacitat(): void
    {
        $service = $this->service();

        $this->postJson('/api/appointments', $this->payload($service, ['privacy_accepted' => false]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('privacy_accepted');
    }

    public function test_rebutja_hora_fora_de_les_franges(): void
    {
        $service = $this->service();

        $this->postJson('/api/appointments', $this->payload($service, ['time' => '13:00']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('time');
    }

    public function test_rebutja_dates_passades_i_de_cap_de_setmana(): void
    {
        $service = $this->service();

        $this->postJson('/api/appointments', $this->payload($service, ['date' => '2020-01-01']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');

        $saturday = $this->firstBookableDay()->next(CarbonImmutable::SATURDAY);
        $this->postJson('/api/appointments', $this->payload($service, ['date' => $saturday->toDateString()]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');
    }

    public function test_no_es_pot_reservar_dins_dels_12_dies_naturals_seguents(): void
    {
        $service = $this->service();

        // Cap dia laborable des de demà fins a avui + 12 és reservable.
        for ($n = 1; $n <= 12; $n++) {
            $date = CarbonImmutable::today()->addDays($n);
            if ($date->isWeekend()) {
                continue;
            }

            $this->postJson('/api/appointments', $this->payload($service, ['date' => $date->toDateString()]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('date');

            $this->getJson('/api/availability?' . http_build_query(['date' => $date->toDateString(), 'service_id' => $service->id]))
                ->assertOk()->assertJsonPath('slots', []);
        }

        // El dia 13 sí (si és laborable; si no, el primer laborable següent).
        $this->postJson('/api/appointments', $this->payload($service, ['date' => $this->firstBookableDay()->toDateString()]))
            ->assertCreated();
        $this->assertGreaterThanOrEqual(13, CarbonImmutable::today()->diffInDays($this->firstBookableDay()));
    }
}

