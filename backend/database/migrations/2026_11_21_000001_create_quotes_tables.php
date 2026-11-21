<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pressupost: document previ a la reparació (RD 1457/1986, art. 14).
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->nullable()->unique();   // P-2026-0001, s'assigna en crear-lo
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 10)->default('draft');          // draft | sent | accepted | rejected
            $table->date('issued_on');
            $table->date('valid_until');
            $table->decimal('tax_rate', 4, 2)->default(21);          // IVA en %
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        // Línies del pressupost: mà d'obra, recanvis o altres conceptes.
        Schema::create('quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('kind', 10);                              // labour | part | other
            $table->string('description');
            $table->decimal('quantity', 8, 2);
            $table->decimal('unit_price', 10, 2);                    // preu unitari sense IVA
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quotes');
    }
};
