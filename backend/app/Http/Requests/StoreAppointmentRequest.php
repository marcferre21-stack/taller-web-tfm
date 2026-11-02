<?php

namespace App\Http\Requests;

use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('active', true)],
            'vehicle_type' => ['required', Rule::in(['cotxe', 'moto'])],
            // Matrícula: lletres, números, espais i guions (accepta formats antics i nous).
            'plate' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z0-9][A-Za-z0-9 \-]{2,11}$/'],
            'vehicle_model' => ['nullable', 'string', 'max:120'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['required', 'string', 'regex:/^[0-9 +]{9,20}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'privacy_accepted' => ['required', 'accepted'],
        ];
    }

    /** Valida que el dia sigui reservable i que l'hora sigui una franja vàlida. */
    public function after(): array
    {
        return [
            function ($validator) {
                if ($validator->errors()->hasAny(['date', 'time'])) {
                    return;
                }

                $availability = app(AvailabilityService::class);
                $date = CarbonImmutable::createFromFormat('Y-m-d', $this->input('date'));

                if (! $availability->isBookableDate($date)) {
                    $validator->errors()->add('date', 'No es pot reservar en aquesta data.');
                    return;
                }

                if (! in_array($this->input('time'), $availability->slotTimes(), true)) {
                    $validator->errors()->add('time', 'L\'hora no correspon a cap franja d\'atenció.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required' => 'Cal triar un servei.',
            'service_id.exists' => 'El servei seleccionat no està disponible.',
            'vehicle_type.required' => 'Cal indicar si és un cotxe o una moto.',
            'vehicle_type.in' => 'El tipus de vehicle ha de ser cotxe o moto.',
            'plate.required' => 'Cal indicar la matrícula.',
            'plate.regex' => 'La matrícula no té un format vàlid.',
            'date.required' => 'Cal triar una data.',
            'date.date_format' => 'La data ha de tenir el format AAAA-MM-DD.',
            'time.required' => 'Cal triar una hora.',
            'time.date_format' => 'L\'hora ha de tenir el format HH:MM.',
            'name.required' => 'Cal indicar el nom.',
            'email.required' => 'Cal indicar el correu electrònic.',
            'email.email' => 'El correu electrònic no és vàlid.',
            'phone.required' => 'Cal indicar un telèfon.',
            'phone.regex' => 'El telèfon no és vàlid.',
            'privacy_accepted.required' => 'Cal acceptar la política de privacitat.',
            'privacy_accepted.accepted' => 'Cal acceptar la política de privacitat.',
        ];
    }
}
