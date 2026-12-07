<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Client i vehicle d'una cita o d'un pressupost creats pel personal del taller.
 * Cada un es pot triar entre els que ja existeixen (customer_id / vehicle_id) o
 * crear de nou en el mateix moment (new_customer / new_vehicle).
 */
class CustomerVehicleResolver
{
    public const MSG_EMAIL_TAKEN = 'Ja hi ha un client amb aquest correu. Tria\'l a la llista de clients existents.';
    public const MSG_PLATE_TAKEN = 'Aquesta matrícula ja està registrada. Tria el vehicle entre els existents.';

    /**
     * Regles de les dades d'un client nou. Amb $prefix buit són camps de primer nivell (obligatoris);
     * amb un prefix (p. ex. new_customer) només són obligatoris quan aquest grup hi és.
     */
    public function customerRules(string $prefix = ''): array
    {
        $required = $prefix === '' ? 'required' : 'required_with:' . $prefix;
        $key = fn (string $f) => $prefix === '' ? $f : "$prefix.$f";

        return [
            $key('name') => [$required, 'string', 'min:2', 'max:120'],
            $key('email') => [$required, 'email:rfc', 'max:190', Rule::unique('customers', 'email')],
            $key('phone') => [$required, 'string', 'regex:/^[0-9 +]{9,20}$/'],
        ];
    }

    /** Regles de les dades d'un vehicle nou (mateix criteri de prefix que customerRules). */
    public function vehicleRules(string $prefix = ''): array
    {
        $required = $prefix === '' ? 'required' : 'required_with:' . $prefix;
        $key = fn (string $f) => $prefix === '' ? $f : "$prefix.$f";

        return [
            $key('type') => [$required, Rule::in(['cotxe', 'moto'])],
            $key('plate') => [$required, 'string', 'max:12', 'regex:/^[A-Za-z0-9][A-Za-z0-9 \-]{2,11}$/', Rule::unique('vehicles', 'plate')],
            $key('model') => ['nullable', 'string', 'max:120'],
        ];
    }

    /** Missatges d'error en català per a les regles anteriors. */
    public function messages(string $customerPrefix = 'new_customer', string $vehiclePrefix = 'new_vehicle'): array
    {
        $c = $customerPrefix === '' ? '' : $customerPrefix . '.';
        $v = $vehiclePrefix === '' ? '' : $vehiclePrefix . '.';

        return [
            "{$c}name.required_with" => 'Cal indicar el nom del client nou.',
            "{$c}name.required" => 'Cal indicar el nom del client.',
            "{$c}email.required_with" => 'Cal indicar el correu del client nou.',
            "{$c}email.required" => 'Cal indicar el correu del client.',
            "{$c}email.email" => 'El correu electrònic del client no és vàlid.',
            "{$c}email.unique" => self::MSG_EMAIL_TAKEN,
            "{$c}phone.required_with" => 'Cal indicar el telèfon del client nou.',
            "{$c}phone.required" => 'Cal indicar el telèfon del client.',
            "{$c}phone.regex" => 'El telèfon del client no és vàlid.',
            "{$v}type.required_with" => 'Cal indicar si el vehicle nou és un cotxe o una moto.',
            "{$v}type.required" => 'Cal indicar si el vehicle és un cotxe o una moto.',
            "{$v}type.in" => 'El tipus de vehicle ha de ser cotxe o moto.',
            "{$v}plate.required_with" => 'Cal indicar la matrícula del vehicle nou.',
            "{$v}plate.required" => 'Cal indicar la matrícula del vehicle.',
            "{$v}plate.regex" => 'La matrícula no té un format vàlid.',
            "{$v}plate.unique" => self::MSG_PLATE_TAKEN,
        ];
    }

    /** Neteja espais i majúscules d'un grup de camps: el correu en minúscules i la matrícula en majúscules. */
    public function normalizeGroup(array $values): array
    {
        foreach ($values as $k => $v) {
            if (is_string($v)) {
                $values[$k] = trim($v);
            }
        }
        if (isset($values['email']) && is_string($values['email'])) {
            $values['email'] = Str::lower($values['email']);
        }
        if (isset($values['plate']) && is_string($values['plate'])) {
            $values['plate'] = Str::upper($values['plate']);
        }

        return $values;
    }

    /** Normalitza els grups new_customer i new_vehicle d'una petició. */
    public function normalize(array $input): array
    {
        foreach (['new_customer', 'new_vehicle'] as $group) {
            if (isset($input[$group]) && is_array($input[$group])) {
                $input[$group] = $this->normalizeGroup($input[$group]);
            }
        }

        return $input;
    }

    /**
     * Valida la petició amb les regles pròpies del cas ($rules) més les del client i del vehicle:
     * es tria un client existent o se'n crea un de nou (mai les dues coses), i igual amb el vehicle.
     *
     * @return array<string,mixed> Dades validades.
     */
    public function validate(Request $request, array $rules, array $messages = []): array
    {
        $input = $this->normalize($request->all());

        $rules += [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'new_customer' => ['nullable', 'array'],
            'new_vehicle' => ['nullable', 'array'],
        ]
            + $this->customerRules('new_customer')
            + $this->vehicleRules('new_vehicle');

        $messages += $this->messages() + [
            'customer_id.exists' => 'El client seleccionat no existeix.',
            'vehicle_id.exists' => 'El vehicle seleccionat no existeix.',
        ];

        $validator = Validator::make($input, $rules, $messages);
        $validator->after(function ($validator) use ($input) {
            if ($validator->errors()->hasAny(['customer_id', 'vehicle_id', 'new_customer', 'new_vehicle'])) {
                return;
            }

            $customerId = $input['customer_id'] ?? null;
            $vehicleId = $input['vehicle_id'] ?? null;
            $newCustomer = filled($input['new_customer'] ?? null);
            $newVehicle = filled($input['new_vehicle'] ?? null);

            if (filled($customerId) === $newCustomer) {
                $validator->errors()->add($newCustomer ? 'new_customer' : 'customer_id',
                    $newCustomer ? 'Tria un client existent o crea\'n un de nou, però no les dues coses.' : 'Cal triar un client o crear-ne un de nou.');
            }
            if (filled($vehicleId) === $newVehicle) {
                $validator->errors()->add($newVehicle ? 'new_vehicle' : 'vehicle_id',
                    $newVehicle ? 'Tria un vehicle existent o crea\'n un de nou, però no les dues coses.' : 'Cal triar un vehicle o crear-ne un de nou.');
            }
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($newCustomer && filled($vehicleId)) {
                $validator->errors()->add('vehicle_id', 'Un client nou no pot tenir un vehicle existent: indica\'n les dades.');
            } elseif (filled($customerId) && filled($vehicleId)
                && ! Vehicle::whereKey($vehicleId)->where('customer_id', $customerId)->exists()) {
                $validator->errors()->add('vehicle_id', 'El vehicle no pertany a aquest client.');
            }
        });

        return $validator->validate();
    }

    /**
     * Desa el client i el vehicle nous (si n'hi ha) i retorna la parella definitiva.
     * Cal cridar-ho dins d'una transacció, perquè si la resta falla no quedin dades a mitges.
     *
     * @param  array<string,mixed> $data Dades ja validades amb validate().
     * @return array{0: Customer, 1: Vehicle}
     */
    public function resolve(array $data): array
    {
        if (filled($data['new_customer'] ?? null)) {
            $c = $data['new_customer'];
            $customer = Customer::create(['name' => $c['name'], 'email' => $c['email'], 'phone' => $c['phone']]);
        } else {
            $customer = Customer::findOrFail($data['customer_id']);
        }

        if (filled($data['new_vehicle'] ?? null)) {
            $v = $data['new_vehicle'];
            $vehicle = Vehicle::create([
                'customer_id' => $customer->id,
                'type' => $v['type'],
                'plate' => $v['plate'],
                'model' => filled($v['model'] ?? null) ? $v['model'] : null,
            ]);
        } else {
            $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        }

        return [$customer, $vehicle];
    }
}
