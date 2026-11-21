<?php

/*
 * Paràmetres del negoci: horari d'obertura i regles de reserva.
 * Es canvien aquí, sense tocar el codi de l'aplicació.
 */
return [
    // Dies de la setmana en què el taller obre (0 = diumenge ... 6 = dissabte).
    'working_days' => [1, 2, 3, 4, 5],

    // Franges d'atenció. Les cites comencen cada `slot_minutes` minuts.
    'opening_blocks' => [
        ['start' => '08:30', 'end' => '13:00'],
        ['start' => '15:00', 'end' => '18:30'],
    ],

    'slot_minutes' => 30,

    // Cites simultànies per franja (un sol lloc de treball de moment).
    'capacity_per_slot' => 1,

    // Antelació mínima i màxima per reservar, en dies.
    'min_days_ahead' => 1,
    'max_days_ahead' => 60,

    // Dades del negoci que apareixen als correus (valors fictícies fins que hi hagi les reals).
    'business' => [
        'name' => env('TALLER_NAME', 'Taller Mecànic'),
        'phone' => env('TALLER_PHONE', '000 000 000'),
        'email' => env('TALLER_EMAIL', 'info@taller.example'),
        'address' => env('TALLER_ADDRESS', 'Carrer del Taller, 1, 00000 Població'),
    ],
];
