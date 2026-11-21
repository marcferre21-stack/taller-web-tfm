<?php

namespace Tests\Feature;

use App\Mail\AppointmentReceived;
use App\Mail\AppointmentStatusChanged;
use App\Mail\QuoteSent;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Avisos per correu: reserva, canvi d'estat de la cita i pressupost enviat. */
class MailNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function service(): Service
    {
        return Service::create([
            'slug' => 'pneumatics', 'name' => 'Pneumàtics', 'description' => 'x',
            'vehicle_types' => ['cotxe', 'moto'], 'duration_minutes' => 60, 'active' => true,
        ]);
    }

    private function book(): \Illuminate\Testing\TestResponse
    {
        $date = CarbonImmutable::tomorrow();
        while ($date->isWeekend()) {
            $date = $date->addDay();
        }

        return $this->postJson('/api/appointments', [
            'service_id' => $this->service()->id, 'vehicle_type' => 'cotxe', 'plate' => '1234 ABC',
            'vehicle_model' => 'Seat Ibiza', 'date' => $date->toDateString(), 'time' => '09:00',
            'name' => 'Anna Prova', 'email' => 'anna@example.com', 'phone' => '600123456',
            'privacy_accepted' => true,
        ]);
    }

    private function staff(): static
    {
        return $this->withToken(User::factory()->create(['role' => 'mecanic'])->createToken('t')->plainTextToken);
    }

    public function test_en_reservar_s_envia_un_correu_al_client(): void
    {
        Mail::fake();

        $r = $this->book()->assertCreated();

        Mail::assertSent(AppointmentReceived::class, function (AppointmentReceived $m) use ($r) {
            return $m->hasTo('anna@example.com')
                && str_contains($m->render(), $r->json('data.reference'))
                && str_contains($m->render(), 'pendent de confirmació');
        });
        Mail::assertSentCount(1);
    }

    public function test_un_error_de_correu_no_trenca_la_reserva(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP caigut'));

        $this->book()->assertCreated();

        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_avisa_en_confirmar_i_cancellar_pero_no_en_altres_canvis(): void
    {
        $id = $this->book()->json('data.id');
        Mail::fake();

        $this->staff()->patchJson("/api/admin/appointments/$id", ['status' => 'confirmed'])->assertOk();
        Mail::assertSent(AppointmentStatusChanged::class, fn ($m) => $m->hasTo('anna@example.com')
            && str_contains($m->render(), 'confirmada'));

        // Repetir el mateix estat no torna a enviar res.
        $this->app['auth']->forgetGuards();
        $this->staff()->patchJson("/api/admin/appointments/$id", ['status' => 'confirmed'])->assertOk();
        Mail::assertSentCount(1);

        // "Feta" no genera avís.
        $this->app['auth']->forgetGuards();
        $this->staff()->patchJson("/api/admin/appointments/$id", ['status' => 'done'])->assertOk();
        Mail::assertSentCount(1);

        $this->app['auth']->forgetGuards();
        $this->staff()->patchJson("/api/admin/appointments/$id", ['status' => 'cancelled'])->assertOk();
        Mail::assertSentCount(2);
        Mail::assertSent(AppointmentStatusChanged::class, fn ($m) => str_contains($m->render(), 'cancel·lada'));
    }

    public function test_en_enviar_un_pressupost_el_client_rep_el_detall(): void
    {
        $customer = Customer::create(['name' => 'Anna Prova', 'email' => 'anna@example.com', 'phone' => '600123456']);
        $vehicle = Vehicle::create(['customer_id' => $customer->id, 'type' => 'cotxe', 'plate' => '1234 ABC']);
        $token = User::factory()->create(['role' => 'admin'])->createToken('t')->plainTextToken;

        $id = $this->withToken($token)->postJson('/api/admin/quotes', [
            'customer_id' => $customer->id, 'vehicle_id' => $vehicle->id,
            'lines' => [
                ['kind' => 'labour', 'description' => 'Mà d\'obra', 'quantity' => 2, 'unit_price' => 40],
                ['kind' => 'part', 'description' => 'Pastilles de fre', 'quantity' => 1, 'unit_price' => 55.5],
            ],
        ])->assertCreated()->json('data.id');

        Mail::fake();

        // L'esborrany no s'envia fins que es marca com a enviat.
        Mail::assertNothingSent();

        $this->withToken($token)->patchJson("/api/admin/quotes/$id", ['status' => 'sent'])->assertOk();

        Mail::assertSent(QuoteSent::class, function (QuoteSent $m) {
            $html = $m->render();

            return $m->hasTo('anna@example.com')
                && str_contains($html, 'Pastilles de fre')
                && str_contains($html, '163,96');
        });
    }
}
