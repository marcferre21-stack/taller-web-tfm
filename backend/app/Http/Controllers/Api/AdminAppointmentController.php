<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AvailabilityService;
use App\Services\CustomerVehicleResolver;
use App\Services\Notifier;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

    /**
     * POST /api/admin/appointments: el personal crea una cita (p. ex. per telèfon o en persona).
     * El client i el vehicle es trien entre els existents o es creen en el mateix moment.
     */
    public function store(
        Request $request,
        AvailabilityService $availability,
        CustomerVehicleResolver $people,
        Notifier $notifier,
    ): JsonResponse {
        $data = $people->validate($request, [
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'status' => ['nullable', Rule::in([Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'notify_customer' => ['nullable', 'boolean'],
        ], [
            'service_id.required' => 'Cal triar un servei.',
            'service_id.exists' => 'El servei seleccionat no està disponible.',
            'date.required' => 'Cal triar una data.',
            'date.date_format' => 'La data ha de tenir el format AAAA-MM-DD.',
            'time.required' => 'Cal triar una hora.',
            'time.date_format' => "L'hora ha de tenir el format HH:MM.",
            'status.in' => "L'estat inicial ha de ser pendent o confirmada.",
        ]);

        $date = CarbonImmutable::createFromFormat('Y-m-d', $data['date']);

        // El personal pot reservar amb menys antelació que el públic, però no en el passat.
        if (! $availability->isBookableDate($date, (int) config('taller.staff_min_days_ahead'))) {
            throw ValidationException::withMessages(['date' => ['El taller no obre aquest dia o la data és fora de l\'interval permès.']]);
        }
        if (! in_array($data['time'], $availability->slotTimes(), true)) {
            throw ValidationException::withMessages(['time' => ['L\'hora no correspon a cap franja d\'atenció.']]);
        }
        $local = CarbonImmutable::now(config('taller.timezone'));
        if ($data['date'] < $local->toDateString()
            || ($data['date'] === $local->toDateString() && $data['time'] <= $local->format('H:i'))) {
            throw ValidationException::withMessages(['time' => ['Aquesta data i hora ja han passat.']]);
        }

        $status = $data['status'] ?? Appointment::STATUS_CONFIRMED;

        $appointment = DB::transaction(function () use ($data, $date, $status, $availability, $people, $request) {
            if ($availability->isSlotFull($date, $data['time'], lock: true)) {
                throw ValidationException::withMessages(['time' => ['Aquesta franja ja està ocupada. Tria una altra hora.']]);
            }

            [$customer, $vehicle] = $people->resolve($data);

            return Appointment::create([
                'reference' => Appointment::newReference(),
                'service_id' => $data['service_id'],
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'date' => $date->toDateString(),
                'time' => $data['time'],
                'notes' => $data['notes'] ?? null,
                'status' => $status,
                'managed_by' => $request->user()->id,
                // Cita creada pel taller: no passa pel formulari web, no hi ha consentiment web que registrar.
                'privacy_accepted_at' => null,
            ]);
        });

        // Per defecte s'avisa el client per correu (confirmada o rebuda, segons l'estat inicial).
        if ($request->boolean('notify_customer', true)) {
            $status === Appointment::STATUS_CONFIRMED
                ? $notifier->appointmentStatusChanged($appointment)
                : $notifier->appointmentReceived($appointment);
        }

        return response()->json(
            ['data' => $this->present($appointment->load(['service', 'customer', 'vehicle', 'manager']))],
            201,
        );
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
