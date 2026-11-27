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

        // Comptes del personal. En desenvolupament i proves hi ha una contrasenya per defecte;
        // en producció NO: si no es defineix la contrasenya a l'entorn, el compte no es crea.
        $this->staff('Administrador', config('taller.seed.admin_email'), config('taller.seed.admin_password'), 'admin');
        $this->staff('Mecànic', config('taller.seed.mecanic_email'), config('taller.seed.mecanic_password'), 'mecanic');
    }

    private function staff(string $name, string $email, ?string $password, string $role): void
    {
        $password ??= app()->isProduction() ? null : 'canvia-aquesta-contrasenya';

        if (blank($password)) {
            return;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->password = Hash::make($password);
        $user->role = $role;
        $user->save();
    }
}
