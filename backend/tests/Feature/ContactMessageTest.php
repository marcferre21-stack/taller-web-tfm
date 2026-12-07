<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Formulari de contacte públic i la seva gestió al panell del personal. */
class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Anna Prova',
            'email' => 'Anna@Example.com ',
            'phone' => '600 123 456',
            'topic' => 'pressupost',
            'message' => 'Voldria un pressupost per canviar els frens del cotxe.',
            'extra' => 'Seat Ibiza 2015, matrícula 1234 ABC. Millor a les tardes.',
            'privacy_accepted' => true,
        ], $overrides);
    }

    private function staff(string $role = 'mecanic'): static
    {
        return $this->withToken(User::factory()->create(['role' => $role])->createToken('t')->plainTextToken);
    }

    private function message(array $overrides = []): ContactMessage
    {
        return ContactMessage::create(array_merge([
            'name' => 'Pere Exemple', 'email' => 'pere@example.com', 'phone' => null,
            'topic' => 'consulta', 'message' => 'Quin horari teniu a l\'agost?', 'extra' => null,
            'status' => 'new', 'privacy_accepted_at' => now(),
        ], $overrides));
    }

    public function test_el_public_envia_el_formulari(): void
    {
        $this->postJson('/api/contact-messages', $this->payload())->assertCreated()->assertJsonStructure(['data' => ['id']]);

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Anna Prova', 'email' => 'anna@example.com', 'topic' => 'pressupost', 'status' => 'new',
        ]);
        $this->assertNotNull(ContactMessage::first()->privacy_accepted_at);
    }

    public function test_telefon_i_informacio_addicional_son_opcionals(): void
    {
        $this->postJson('/api/contact-messages', $this->payload(['phone' => null, 'extra' => null]))->assertCreated();

        $m = ContactMessage::first();
        $this->assertNull($m->phone);
        $this->assertNull($m->extra);
    }

    public function test_valida_els_camps_i_el_consentiment(): void
    {
        $this->postJson('/api/contact-messages', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'topic', 'message', 'privacy_accepted']);

        $this->postJson('/api/contact-messages', $this->payload(['email' => 'no-es-un-correu', 'topic' => 'altra-cosa', 'message' => 'curt']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'topic', 'message']);

        $this->postJson('/api/contact-messages', $this->payload(['privacy_accepted' => false]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('privacy_accepted');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_limita_els_enviaments_per_minut(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/contact-messages', $this->payload())->assertCreated();
        }

        $this->postJson('/api/contact-messages', $this->payload())->assertStatus(429);
    }

    public function test_el_panell_exigeix_personal(): void
    {
        $this->getJson('/api/admin/contact-messages')->assertStatus(401);

        $token = User::factory()->create(['role' => 'user'])->createToken('t')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/contact-messages')->assertStatus(403);
    }

    public function test_el_personal_veu_els_formularis_i_filtra_per_estat(): void
    {
        $old = $this->message(['name' => 'Antic', 'status' => 'done']);
        $old->forceFill(['created_at' => now()->subDays(2)])->save();
        $this->message(['name' => 'Recent']);

        $this->staff()->getJson('/api/admin/contact-messages')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Recent')
            ->assertJsonPath('data.0.topic_label', 'Consulta')
            ->assertJsonPath('data.1.name', 'Antic')
            ->assertJsonPath('new_count', 1);

        $this->app['auth']->forgetGuards();
        $this->staff()->getJson('/api/admin/contact-messages?status=done')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Antic');

        $this->app['auth']->forgetGuards();
        $this->staff()->getJson('/api/admin/contact-messages?status=inventat')->assertStatus(422);
    }

    public function test_el_personal_canvia_l_estat_i_en_queda_constancia(): void
    {
        $m = $this->message();
        $mecanic = User::factory()->create(['role' => 'mecanic', 'name' => 'Mecànic Prova']);

        $this->withToken($mecanic->createToken('t')->plainTextToken)
            ->patchJson("/api/admin/contact-messages/{$m->id}", ['status' => 'read'])
            ->assertOk()
            ->assertJsonPath('data.status', 'read')
            ->assertJsonPath('data.handled_by', 'Mecànic Prova');

        $this->app['auth']->forgetGuards();
        $this->withToken($mecanic->createToken('t2')->plainTextToken)
            ->patchJson("/api/admin/contact-messages/{$m->id}", ['status' => 'esborrat'])
            ->assertStatus(422);
    }

    public function test_nomes_l_administrador_pot_esborrar(): void
    {
        $m = $this->message();

        $this->staff('mecanic')->deleteJson("/api/admin/contact-messages/{$m->id}")->assertStatus(403);
        $this->assertDatabaseCount('contact_messages', 1);

        $this->app['auth']->forgetGuards();
        $this->staff('admin')->deleteJson("/api/admin/contact-messages/{$m->id}")->assertOk();
        $this->assertDatabaseCount('contact_messages', 0);
    }
}
