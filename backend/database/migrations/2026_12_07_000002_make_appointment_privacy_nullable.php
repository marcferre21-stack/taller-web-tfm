<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les cites que crea el personal del taller (per telèfon o en persona) no passen pel formulari web,
 * així que no hi ha cap consentiment web que registrar: el camp passa a ser opcional (NULL = cita creada pel taller).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('privacy_accepted_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('appointments')->whereNull('privacy_accepted_at')->update(['privacy_accepted_at' => DB::raw('created_at')]);

        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('privacy_accepted_at')->nullable(false)->change();
        });
    }
};
