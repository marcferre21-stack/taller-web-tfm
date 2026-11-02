<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();   // codi que veu el client
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->string('vehicle_type', 10);          // cotxe | moto
            $table->string('plate', 12);
            $table->string('vehicle_model')->nullable();
            $table->date('date');
            $table->string('time', 5);                   // "09:30"
            $table->string('name');
            $table->string('email');
            $table->string('phone', 20);
            $table->text('notes')->nullable();
            $table->string('status', 12)->default('pending'); // pending | confirmed | cancelled | done
            $table->timestamp('privacy_accepted_at');    // constància del consentiment (RGPD)
            $table->timestamps();

            $table->index(['date', 'time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
