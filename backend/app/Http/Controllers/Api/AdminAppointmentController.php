<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\Notifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminAppointmentController extends Controller
{
    private const STATUSES = [
        Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED,
        Appointment::STATUS_CANCELLED, Appointment::STATUS_DONE,
    ];

    private function present(Appointment $a): array
    {
        return [
            'id' => $a->id,
            'reference' => $a->reference,
            'date' => $a->date->toDateString(),
            'time' => $a->time,
            'status' => $a->status,
            'service' => ['id' => $a->service_id, 'name' => $a->service?->name],
            'customer_id' => $a->customer_id,
            'vehicle_id' => $a->vehicle_id,
            'vehicle_type' => $a->vehicle?->type,
            'plate' => $a->vehicle?->plate,
            'vehicle_model' => $a->vehicle?->model,
            'name' => $a->customer?->name,
            'email' => $a->customer?->email,
            'phone' => $a->customer?->phone,
            'notes' => $a->notes,
            'managed_by' => $a->manager?->name,
        ];
    }

    /** GET /api/admin/appointments?date=&status=: llista de cites, ordenada per data i hora. */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);

        $query = Appointment::with(['service', 'customer', 'vehicle', 'manager'])
            ->orderBy('date')->orderBy('time');

        if (! empty($filters['date'])) {
            $query->whereDate('date', $filters['date']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return response()->json(['data' => $query->limit(300)->get()->map(fn ($a) => $this->present($a))]);
    }

    /** PATCH /api/admin/appointments/{appointment}: canvia l'estat i deixa constància de qui ho fa. */
    public function update(Request $request, Appointment $appointment, Notifier $notifier): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ], ['status.in' => "L'estat no és vàlid.", 'status.required' => "Cal indicar l'estat."]);

        $previous = $appointment->status;
        $appointment->update(['status' => $data['status'], 'managed_by' => $request->user()->id]);

        // Només avisem el client quan el taller confirma o cancel·la la cita (no a cada canvi).
        if ($previous !== $appointment->status
            && in_array($appointment->status, [Appointment::STATUS_CONFIRMED, Appointment::STATUS_CANCELLED], true)) {
            $notifier->appointmentStatusChanged($appointment);
        }

        return response()->json(['data' => $this->present($appointment->load(['service', 'customer', 'vehicle', 'manager']))]);
    }
}
