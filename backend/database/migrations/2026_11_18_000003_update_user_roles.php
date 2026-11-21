<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Els usuaris són només el personal del taller que inicia sessió (admin i mecànic).
 * Els clients són una entitat a part (customers) i no tenen compte.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'client')->update(['role' => 'mecanic']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 10)->default('mecanic')->change(); // admin | mecanic
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 10)->default('client')->change();
        });

        DB::table('users')->where('role', 'mecanic')->update(['role' => 'client']);
    }
};
