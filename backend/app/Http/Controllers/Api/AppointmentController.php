<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Services\AvailabilityService;
use App\Services\Notifier;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    /** POST /api/appointments: crea una cita prèvia. */
    public function store(StoreAppointmentRequest $request, AvailabilityService $availability, Notifier $notifier): JsonResponse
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

            // El client s'identifica pel correu i el vehicle per la matrícula: si ja existeixen es reutilitzen.
            $customer = Customer::updateOrCreate(
                ['email' => Str::lower(trim($data['email']))],
                ['name' => trim($data['name']), 'phone' => trim($data['phone'])],
            );

            $vehicleData = ['customer_id' => $customer->id, 'type' => $data['vehicle_type']];
            if (! empty($data['vehicle_model'])) {
                $vehicleData['model'] = $data['vehicle_model'];
            }
            $vehicle = Vehicle::updateOrCreate(['plate' => Str::upper(trim($data['plate']))], $vehicleData);

            return Appointment::create([
                'reference' => $this->newReference(),
                'service_id' => $data['service_id'],
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'date' => $date->toDateString(),
                'time' => $data['time'],
                'notes' => $data['notes'] ?? null,
                'status' => Appointment::STATUS_PENDING,
                'privacy_accepted_at' => now(),
            ]);
        });

        $notifier->appointmentReceived($appointment);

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
