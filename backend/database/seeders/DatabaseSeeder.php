<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['slug' => 'pneumatics', 'name' => 'Pneumàtics', 'duration_minutes' => 60,
                'description' => 'Canvi, equilibrat i alineació de pneumàtics per a cotxes i motos.'],
            ['slug' => 'revisio-manteniment', 'name' => 'Revisió i manteniment', 'duration_minutes' => 90,
                'description' => 'Canvi d\'oli i filtres, frens, líquids i revisió general segons el quilometratge.'],
            ['slug' => 'revisio-pre-itv', 'name' => 'Revisió prèvia a la ITV', 'duration_minutes' => 45,
                'description' => 'Comprovació dels punts que s\'inspeccionen a la ITV abans de passar-la.'],
            ['slug' => 'reparacio', 'name' => 'Reparació mecànica', 'duration_minutes' => 120,
                'description' => 'Diagnosi i reparació d\'avaries. Sempre amb pressupost previ.'],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['slug' => $service['slug']],
                $service + ['vehicle_types' => ['cotxe', 'moto'], 'active' => true],
            );
        }

        // Usuari administrador de proves (només per a desenvolupament).
        $admin = User::firstOrNew(['email' => 'admin@taller.example']);
        $admin->name = 'Administrador';
        $admin->password = Hash::make('canvia-aquesta-contrasenya');
        $admin->role = 'admin';
        $admin->save();

        // Mecànic de proves (només per a desenvolupament).
        $mechanic = User::firstOrNew(['email' => 'mecanic@taller.example']);
        $mechanic->name = 'Mecànic';
        $mechanic->password = Hash::make('canvia-aquesta-contrasenya');
        $mechanic->role = 'mecanic';
        $mechanic->save();
    }
}
