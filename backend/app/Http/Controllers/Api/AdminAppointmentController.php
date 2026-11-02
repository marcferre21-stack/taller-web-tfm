<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminAppointmentController extends Controller
{
    private function present(Appointment $a): array
    {
        return [
            'id' => $a->id,
            'reference' => $a->reference,
            'date' => $a->date->toDateString(),
            'time' => $a->time,
            'status' => $a->status,
            'service' => ['id' => $a->service_id, 'name' => $a->service?->name],
            'vehicle_type' => $a->vehicle_type,
            'plate' => $a->plate,
            'vehicle_model' => $a->vehicle_model,
            'name' => $a->name,
            'email' => $a->email,
            'phone' => $a->phone,
            'notes' => $a->notes,
        ];
    }

    /** GET /api/admin/appointments?date=&status=: llista de cites, ordenada per data i hora. */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in([
                Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_CANCELLED, Appointment::STATUS_DONE,
            ])],
        ]);

        $query = Appointment::with('service')->orderBy('date')->orderBy('time');

        if (! empty($filters['date'])) {
            $query->whereDate('date', $filters['date']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return response()->json(['data' => $query->limit(300)->get()->map(fn ($a) => $this->present($a))]);
    }

    /** PATCH /api/admin/appointments/{appointment}: canvia l'estat d'una cita. */
    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_CANCELLED, Appointment::STATUS_DONE,
            ])],
        ], ['status.in' => "L'estat no és vàlid.", 'status.required' => "Cal indicar l'estat."]);

        $appointment->update(['status' => $data['status']]);

        return response()->json(['data' => $this->present($appointment->load('service'))]);
    }
}
