<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Quote;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Proves dels pressupostos: línies, totals, validesa mínima i estats. */
class QuoteApiTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = Customer::create(['name' => 'Anna Prova', 'email' => 'anna@example.com', 'phone' => '600123456']);
        $this->vehicle = Vehicle::create(['customer_id' => $this->customer->id, 'type' => 'cotxe', 'plate' => '1234 ABC', 'model' => 'Seat Ibiza']);
    }

    private function staff(string $role = 'mecanic'): static
    {
        $token = User::factory()->create(['role' => $role])->createToken('t')->plainTextToken;

        return $this->withToken($token);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'lines' => [
                ['kind' => 'labour', 'description' => 'Mà d\'obra', 'quantity' => 2, 'unit_price' => 40],
                ['kind' => 'part', 'description' => 'Pastilles de fre', 'quantity' => 1, 'unit_price' => 55.5],
            ],
        ], $overrides);
    }

    public function test_requereix_autenticacio_i_rol_de_personal(): void
    {
        $this->getJson('/api/admin/quotes')->assertStatus(401);

        $token = User::factory()->create(['role' => 'user'])->createToken('t')->plainTextToken;
        $this->withToken($token)->postJson('/api/admin/quotes', $this->payload())->assertStatus(403);
    }

    public function test_crea_un_pressupost_amb_referencia_i_totals(): void
    {
        $r = $this->staff()->postJson('/api/admin/quotes', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.customer.email', 'anna@example.com')
            ->assertJsonPath('data.vehicle.plate', '1234 ABC')
            ->assertJsonPath('data.subtotal', 135.5)
            ->assertJsonPath('data.tax', 28.46)
            ->assertJsonPath('data.total', 163.96);

        $this->assertMatchesRegularExpression('/^P-\d{4}-\d{4}$/', $r->json('data.reference'));
        $this->assertCount(2, $r->json('data.lines'));
        $this->assertEquals(80, $r->json('data.lines.0.amount'));
        $this->assertDatabaseHas('quotes', ['customer_id' => $this->customer->id, 'status' => 'draft']);
    }

    public function test_la_validesa_per_defecte_compleix_el_minim_legal(): void
    {
        $r = $this->staff()->postJson('/api/admin/quotes', $this->payload())->assertCreated();

        $min = CarbonImmutable::today()->addWeekdays(Quote::MIN_VALID_WEEKDAYS)->toDateString();
        $this->assertGreaterThanOrEqual($min, $r->json('data.valid_until'));
    }

    public function test_rebutja_una_validesa_inferior_al_minim(): void
    {
        $this->staff()->postJson('/api/admin/quotes', $this->payload([
            'valid_until' => CarbonImmutable::today()->addDays(3)->toDateString(),
        ]))->assertStatus(422)->assertJsonValidationErrors('valid_until');
    }

    public function test_exigeix_linies_i_dades_valides(): void
    {
        $this->staff()->postJson('/api/admin/quotes', $this->payload(['lines' => []]))
            ->assertStatus(422)->assertJsonValidationErrors('lines');

        $this->staff()->postJson('/api/admin/quotes', $this->payload([
            'lines' => [['kind' => 'altres', 'description' => '', 'quantity' => 0, 'unit_price' => -1]],
        ]))->assertStatus(422)->assertJsonValidationErrors([
            'lines.0.kind', 'lines.0.description', 'lines.0.quantity', 'lines.0.unit_price',
        ]);
    }

    public function test_el_vehicle_ha_de_pertanyer_al_client(): void
    {
        $other = Customer::create(['name' => 'Pau', 'email' => 'pau@example.com', 'phone' => '600000001']);
        $foreign = Vehicle::create(['customer_id' => $other->id, 'type' => 'moto', 'plate' => '9999 ZZZ']);

        $this->staff()->postJson('/api/admin/quotes', $this->payload(['vehicle_id' => $foreign->id]))
            ->assertStatus(422)->assertJsonValidationErrors('vehicle_id');
    }

    public function test_edita_un_esborrany_i_substitueix_les_linies(): void
    {
        $id = $this->staff()->postJson('/api/admin/quotes', $this->payload())->json('data.id');

        $this->app['auth']->forgetGuards();
        $this->staff()->putJson("/api/admin/quotes/$id", $this->payload([
            'lines' => [['kind' => 'other', 'description' => 'Diagnosi', 'quantity' => 1, 'unit_price' => 30]],
            'tax_rate' => 10,
        ]))->assertOk()
            ->assertJsonCount(1, 'data.lines')
            ->assertJsonPath('data.subtotal', 30)
            ->assertJsonPath('data.total', 33);

        $this->assertDatabaseCount('quote_lines', 1);
    }

    public function test_flux_d_estats_i_bloqueig_d_edicio(): void
    {
        $id = $this->staff()->postJson('/api/admin/quotes', $this->payload())->json('data.id');

        // No es pot acceptar un esborrany sense haver-lo enviat.
        $this->app['auth']->forgetGuards();
        $this->staff()->patchJson("/api/admin/quotes/$id", ['status' => 'accepted'])
            ->assertStatus(422)->assertJsonValidationErrors('status');

        $this->app['auth']->forgetGuards();
        $this->staff()->patchJson("/api/admin/quotes/$id", ['status' => 'sent'])
            ->assertOk()->assertJsonPath('data.status', 'sent');

        // Enviat: ja no es pot editar ni esborrar.
        $this->app['auth']->forgetGuards();
        $this->staff()->putJson("/api/admin/quotes/$id", $this->payload())->assertStatus(422);
        $this->app['auth']->forgetGuards();
        $this->staff()->deleteJson("/api/admin/quotes/$id")->assertStatus(422);

        $this->app['auth']->forgetGuards();
        $this->staff()->patchJson("/api/admin/quotes/$id", ['status' => 'accepted'])
            ->assertOk()->assertJsonPath('data.status', 'accepted');
    }

    public function test_llista_amb_filtre_i_esborra_un_esborrany(): void
    {
        $token = User::factory()->create(['role' => 'admin'])->createToken('t')->plainTextToken;
        $a = $this->withToken($token)->postJson('/api/admin/quotes', $this->payload())->json('data.id');
        $this->withToken($token)->postJson('/api/admin/quotes', $this->payload())->assertCreated();
        $this->withToken($token)->patchJson("/api/admin/quotes/$a", ['status' => 'sent'])->assertOk();

        $this->withToken($token)->getJson('/api/admin/quotes?status=sent')
            ->assertOk()->assertJsonCount(1, 'data');
        $this->withToken($token)->getJson('/api/admin/quotes')
            ->assertOk()->assertJsonCount(2, 'data');

        $draft = Quote::where('status', 'draft')->first();
        $this->withToken($token)->deleteJson('/api/admin/quotes/' . $draft->id)->assertOk();
        $this->assertDatabaseCount('quotes', 1);
    }

    public function test_esborrar_un_client_esborra_els_seus_pressupostos(): void
    {
        $this->staff('admin')->postJson('/api/admin/quotes', $this->payload())->assertCreated();

        $this->customer->delete();

        $this->assertDatabaseCount('quotes', 0);
        $this->assertDatabaseCount('quote_lines', 0);
    }
}
