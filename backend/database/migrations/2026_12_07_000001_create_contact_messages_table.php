<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Formularis de contacte enviats des del web públic. Els gestiona el personal del taller.
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 20)->nullable();
            $table->string('topic', 20);                              // cita | pressupost | consulta | reclamacio | altres
            $table->text('message');                                  // què necessita
            $table->text('extra')->nullable();                        // informació addicional (vehicle, horari…)
            $table->string('status', 10)->default('new');            // new | read | done
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('privacy_accepted_at');                // constància del consentiment (RGPD)
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
