<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Cal indicar una data.',
            'date.date_format' => 'La data ha de tenir el format AAAA-MM-DD.',
            'service_id.required' => 'Cal indicar un servei.',
            'service_id.exists' => 'El servei seleccionat no existeix.',
        ];
    }
}
