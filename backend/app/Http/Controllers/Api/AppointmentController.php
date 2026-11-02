<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    /** POST /api/appointments: crea una cita prèvia. */
    public function store(StoreAppointmentRequest $request, AvailabilityService $availability): JsonResponse
    {
        $data = $request->validated();
        $date = CarbonImmutable::createFromFormat('Y-m-d', $data['date']);

        // La comprovació i la creació van dins d'una transacció amb bloqueig,
        // perquè dues persones no puguin reservar la mateixa franja alhora.
        $appointment = DB::transaction(function () use ($data, $date, $availability) {
            $taken = Appointment::query()
                ->whereDate('date', $date->toDateString())
                ->where('time', $data['time'])
                ->where('status', '!=', Appointment::STATUS_CANCELLED)
                ->lockForUpdate()
                ->count();

            if ($taken >= (int) config('taller.capacity_per_slot')) {
                throw ValidationException::withMessages([
                    'time' => 'Aquesta franja ja no està disponible. Tria una altra hora.',
                ]);
            }

            return Appointment::create([
                'reference' => $this->newReference(),
                'service_id' => $data['service_id'],
                'vehicle_type' => $data['vehicle_type'],
                'plate' => Str::upper(trim($data['plate'])),
                'vehicle_model' => $data['vehicle_model'] ?? null,
                'date' => $date->toDateString(),
                'time' => $data['time'],
                'name' => trim($data['name']),
                'email' => Str::lower(trim($data['email'])),
                'phone' => trim($data['phone']),
                'notes' => $data['notes'] ?? null,
                'status' => Appointment::STATUS_PENDING,
                'privacy_accepted_at' => now(),
            ]);
        });

        return response()->json([
            'data' => [
                'id' => $appointment->id,
                'reference' => $appointment->reference,
                'date' => $appointment->date->toDateString(),
                'time' => $appointment->time,
                'status' => $appointment->status,
            ],
        ], 201);
    }

    private function newReference(): string
    {
        do {
            $reference = 'C-' . Str::upper(Str::random(8));
        } while (Appointment::where('reference', $reference)->exists());

        return $reference;
    }
}
