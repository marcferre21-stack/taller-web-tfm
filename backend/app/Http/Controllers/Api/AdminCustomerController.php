<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Services\CustomerVehicleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminCustomerController extends Controller
{
    /** GET /api/admin/customers?q=: clients amb els seus vehicles; cerca per nom, correu, telèfon o matrícula. */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $query = Customer::with('vehicles')->withCount('appointments')->orderBy('name');

        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhereHas('vehicles', fn ($v) => $v->where('plate', 'like', $like));
            });
        }

        return response()->json(['data' => $query->limit(200)->get()->map(fn ($c) => $this->present($c))]);
    }

    /**
     * POST /api/admin/customers: dóna d'alta un client, amb un primer vehicle si s'indica.
     * Cos: { name, email, phone, vehicle?: { type, plate, model? } }
     */
    public function store(Request $request, CustomerVehicleResolver $people): JsonResponse
    {
        $input = $people->normalizeGroup($request->all());
        if (isset($input['vehicle']) && is_array($input['vehicle'])) {
            $input['vehicle'] = $people->normalizeGroup($input['vehicle']);
        }

        $data = Validator::make(
            $input,
            $people->customerRules() + ['vehicle' => ['nullable', 'array']] + $people->vehicleRules('vehicle'),
            $people->messages('', 'vehicle'),
        )->validate();

        $customer = DB::transaction(function () use ($data) {
            $customer = Customer::create(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']]);

            if (filled($data['vehicle'] ?? null)) {
                Vehicle::create([
                    'customer_id' => $customer->id,
                    'type' => $data['vehicle']['type'],
                    'plate' => $data['vehicle']['plate'],
                    'model' => filled($data['vehicle']['model'] ?? null) ? $data['vehicle']['model'] : null,
                ]);
            }

            return $customer;
        });

        $customer->load('vehicles')->loadCount('appointments');

        return response()->json(['data' => $this->present($customer)], 201);
    }

    /** GET /api/admin/customers/{customer}: fitxa del client amb vehicles i historial de cites. */
    public function show(Customer $customer): JsonResponse
    {
        $customer->load(['vehicles', 'appointments.service', 'appointments.vehicle'])->loadCount('appointments');

        return response()->json(['data' => $this->present($customer) + [
            'appointments' => $customer->appointments->sortByDesc('date')->values()->map(fn ($a) => [
                'id' => $a->id,
                'reference' => $a->reference,
                'date' => $a->date->toDateString(),
                'time' => $a->time,
                'status' => $a->status,
                'service' => $a->service?->name,
                'plate' => $a->vehicle?->plate,
            ]),
        ]]);
    }

    /** DELETE /api/admin/customers/{customer}: dret de supressió (RGPD). Esborra també vehicles i cites. */
    public function destroy(Customer $customer): JsonResponse
    {
        $customer->delete();

        return response()->json(['data' => ['ok' => true]]);
    }

    private function present(Customer $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'email' => $c->email,
            'phone' => $c->phone,
            'appointments_count' => $c->appointments_count,
            'vehicles' => $c->vehicles->map(fn ($v) => [
                'id' => $v->id, 'type' => $v->type, 'plate' => $v->plate, 'model' => $v->model,
            ])->values(),
        ];
    }
}
