<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Normalitza les cites: les dades del client i del vehicle, que fins ara es desaven dins de
 * la cita, passen a les taules customers i vehicles, i la cita hi queda enllaçada amb claus foranes.
 * Les cites que ja existeixen es migren (un client per correu i un vehicle per matrícula).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->after('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('managed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
        });

        foreach (DB::table('appointments')->orderBy('id')->get() as $a) {
            $email = Str::lower(trim($a->email));
            $customerId = DB::table('customers')->where('email', $email)->value('id')
                ?? DB::table('customers')->insertGetId([
                    'name' => $a->name, 'email' => $email, 'phone' => $a->phone,
                    'created_at' => now(), 'updated_at' => now(),
                ]);

            $plate = Str::upper(trim($a->plate));
            $vehicleId = DB::table('vehicles')->where('plate', $plate)->value('id')
                ?? DB::table('vehicles')->insertGetId([
                    'customer_id' => $customerId, 'type' => $a->vehicle_type, 'plate' => $plate,
                    'model' => $a->vehicle_model, 'created_at' => now(), 'updated_at' => now(),
                ]);

            DB::table('appointments')->where('id', $a->id)
                ->update(['customer_id' => $customerId, 'vehicle_id' => $vehicleId]);
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['vehicle_type', 'plate', 'vehicle_model', 'name', 'email', 'phone']);
        });

        // Un cop migrades les dades, client i vehicle passen a ser obligatoris.
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable(false)->change();
            $table->foreignId('vehicle_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('vehicle_type', 10)->nullable();
            $table->string('plate', 12)->nullable();
            $table->string('vehicle_model')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
        });

        foreach (DB::table('appointments')->get() as $a) {
            $customer = DB::table('customers')->find($a->customer_id);
            $vehicle = DB::table('vehicles')->find($a->vehicle_id);
            DB::table('appointments')->where('id', $a->id)->update([
                'vehicle_type' => $vehicle?->type, 'plate' => $vehicle?->plate, 'vehicle_model' => $vehicle?->model,
                'name' => $customer?->name, 'email' => $customer?->email, 'phone' => $customer?->phone,
            ]);
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('managed_by');
            $table->dropConstrainedForeignId('vehicle_id');
            $table->dropConstrainedForeignId('customer_id');
        });
    }
};
