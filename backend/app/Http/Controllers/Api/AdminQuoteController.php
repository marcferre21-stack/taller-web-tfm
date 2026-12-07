<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Quote;
use App\Models\Customer;
use App\Models\QuoteLine;
use App\Services\CustomerVehicleResolver;
use App\Services\Notifier;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Pressupostos: els crea i gestiona el personal del taller (administrador i mecànic). */
class AdminQuoteController extends Controller
{
    private const RELATIONS = ['customer', 'vehicle', 'author', 'lines'];

    public function __construct(private readonly CustomerVehicleResolver $people)
    {
    }

    private function present(Quote $q): array
    {
        return [
            'id' => $q->id,
            'reference' => $q->reference,
            'status' => $q->status,
            'issued_on' => $q->issued_on->toDateString(),
            'valid_until' => $q->valid_until->toDateString(),
            'tax_rate' => (float) $q->tax_rate,
            'notes' => $q->notes,
            'appointment_id' => $q->appointment_id,
            'customer' => ['id' => $q->customer->id, 'name' => $q->customer->name, 'email' => $q->customer->email, 'phone' => $q->customer->phone],
            'vehicle' => ['id' => $q->vehicle->id, 'type' => $q->vehicle->type, 'plate' => $q->vehicle->plate, 'model' => $q->vehicle->model],
            'created_by' => $q->author?->name,
            'lines' => $q->lines->map(fn (QuoteLine $l) => [
                'id' => $l->id,
                'kind' => $l->kind,
                'description' => $l->description,
                'quantity' => (float) $l->quantity,
                'unit_price' => (float) $l->unit_price,
                'amount' => $l->amount(),
            ])->values(),
            'subtotal' => $q->subtotal(),
            'tax' => $q->taxAmount(),
            'total' => $q->total(),
        ];
    }

    /** GET /api/admin/quotes?status=&customer_id= */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Quote::STATUSES)],
            'customer_id' => ['nullable', 'integer'],
        ]);

        $query = Quote::with(self::RELATIONS)->orderByDesc('issued_on')->orderByDesc('id');
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        return response()->json(['data' => $query->limit(300)->get()->map(fn ($q) => $this->present($q))]);
    }

    public function show(Quote $quote): JsonResponse
    {
        return response()->json(['data' => $this->present($quote->load(self::RELATIONS))]);
    }

    /**
     * POST /api/admin/quotes
     * El client i el vehicle es poden triar (customer_id, vehicle_id) o crear de nou (new_customer, new_vehicle).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $quote = DB::transaction(function () use ($data, $request) {
            [$customer, $vehicle] = $this->people->resolve($data);
            $this->checkAppointment($data, $customer);

            $issued = CarbonImmutable::today();
            $quote = Quote::create([
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'appointment_id' => $data['appointment_id'] ?? null,
                'created_by' => $request->user()->id,
                'status' => Quote::STATUS_DRAFT,
                'issued_on' => $issued,
                'valid_until' => $data['valid_until'] ?? $issued->addWeekdays(15)->toDateString(),
                'tax_rate' => $data['tax_rate'] ?? 21,
                'notes' => $data['notes'] ?? null,
            ]);
            $quote->update(['reference' => sprintf('P-%s-%04d', $issued->year, $quote->id)]);
            $this->syncLines($quote, $data['lines']);

            return $quote;
        });

        return response()->json(['data' => $this->present($quote->load(self::RELATIONS))], 201);
    }

    /** PUT /api/admin/quotes/{quote}: només mentre és un esborrany. */
    public function update(Request $request, Quote $quote): JsonResponse
    {
        $this->ensureDraft($quote);
        $data = $this->validated($request);

        DB::transaction(function () use ($quote, $data) {
            [$customer, $vehicle] = $this->people->resolve($data);
            $this->checkAppointment($data, $customer);

            $quote->update([
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'appointment_id' => $data['appointment_id'] ?? null,
                'valid_until' => $data['valid_until'] ?? $quote->valid_until,
                'tax_rate' => $data['tax_rate'] ?? $quote->tax_rate,
                'notes' => $data['notes'] ?? null,
            ]);
            $this->syncLines($quote, $data['lines']);
        });

        return response()->json(['data' => $this->present($quote->fresh(self::RELATIONS))]);
    }

    /** PATCH /api/admin/quotes/{quote}: canvia l'estat (esborrany → enviat → acceptat/rebutjat). */
    public function updateStatus(Request $request, Quote $quote, Notifier $notifier): JsonResponse
    {
        $data = $request->validate(
            ['status' => ['required', Rule::in(Quote::STATUSES)]],
            ['status.in' => "L'estat no és vàlid.", 'status.required' => "Cal indicar l'estat."],
        );

        $allowed = [
            Quote::STATUS_DRAFT => [Quote::STATUS_SENT],
            Quote::STATUS_SENT => [Quote::STATUS_ACCEPTED, Quote::STATUS_REJECTED, Quote::STATUS_DRAFT],
            Quote::STATUS_ACCEPTED => [],
            Quote::STATUS_REJECTED => [Quote::STATUS_DRAFT],
        ];
        if (! in_array($data['status'], $allowed[$quote->status], true)) {
            throw ValidationException::withMessages(['status' => ['Aquest canvi d\'estat no és possible.']]);
        }

        $quote->update(['status' => $data['status']]);

        if ($quote->status === Quote::STATUS_SENT) {
            $notifier->quoteSent($quote);
        }

        return response()->json(['data' => $this->present($quote->load(self::RELATIONS))]);
    }

    /** DELETE /api/admin/quotes/{quote}: només esborranys. */
    public function destroy(Quote $quote): JsonResponse
    {
        $this->ensureDraft($quote);
        $quote->delete();

        return response()->json(['data' => ['ok' => true]]);
    }

    private function validated(Request $request): array
    {
        $minValid = CarbonImmutable::today()->addWeekdays(Quote::MIN_VALID_WEEKDAYS)->toDateString();

        return $this->people->validate($request, [
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
            'valid_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:' . $minValid],
            'tax_rate' => ['nullable', 'numeric', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.kind' => ['required', Rule::in(QuoteLine::KINDS)],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999'],
        ], [
            'valid_until.after_or_equal' => 'La validesa ha de ser com a mínim de ' . Quote::MIN_VALID_WEEKDAYS . ' dies hàbils.',
            'lines.required' => 'El pressupost necessita almenys una línia.',
            'lines.min' => 'El pressupost necessita almenys una línia.',
            'lines.*.description.required' => 'Cada línia necessita una descripció.',
        ]);
    }

    /** La cita vinculada (si n'hi ha) ha de ser del mateix client. Dins la transacció: si falla, es desfà tot. */
    private function checkAppointment(array $data, Customer $customer): void
    {
        if (! empty($data['appointment_id'])
            && ! Appointment::whereKey($data['appointment_id'])->where('customer_id', $customer->id)->exists()) {
            throw ValidationException::withMessages(['appointment_id' => ['La cita no pertany a aquest client.']]);
        }
    }

    private function ensureDraft(Quote $quote): void
    {
        if ($quote->status !== Quote::STATUS_DRAFT) {
            throw ValidationException::withMessages(['status' => ['Només es pot modificar un pressupost en esborrany.']]);
        }
    }

    private function syncLines(Quote $quote, array $lines): void
    {
        $quote->lines()->delete();
        foreach (array_values($lines) as $i => $line) {
            $quote->lines()->create([
                'position' => $i,
                'kind' => $line['kind'],
                'description' => $line['description'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
            ]);
        }
    }
}
