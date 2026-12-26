<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Catàleg de serveis del taller: només l'administrador el pot canviar.
 *
 * Un servei amb cites no s'esborra (la base de dades ho impedeix i, a més, es perdria
 * l'historial): es desactiva, i deixa de sortir al web i de poder-se reservar.
 */
class AdminServiceController extends Controller
{
    private const VEHICLE_TYPES = ['cotxe', 'moto'];

    private function present(Service $s): array
    {
        return [
            'id' => $s->id,
            'slug' => $s->slug,
            'name' => $s->name,
            'description' => $s->description,
            'vehicle_types' => $s->vehicle_types,
            'duration_minutes' => $s->duration_minutes,
            'active' => $s->active,
            'appointments_count' => $s->appointments_count ?? $s->appointments()->count(),
        ];
    }

    /** @return array<string, mixed> */
    private function rules(?Service $service = null): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80', Rule::unique('services', 'name')->ignore($service?->id)],
            'description' => ['required', 'string', 'min:10', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'between:15,480'],
            'vehicle_types' => ['required', 'array', 'min:1'],
            'vehicle_types.*' => ['string', 'distinct', Rule::in(self::VEHICLE_TYPES)],
            'active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'name.required' => 'Cal indicar el nom del servei.',
            'name.min' => 'El nom del servei és massa curt.',
            'name.max' => 'El nom del servei no pot passar de 80 caràcters.',
            'name.unique' => 'Ja hi ha un servei amb aquest nom.',
            'description.required' => 'Cal indicar una descripció.',
            'description.min' => 'La descripció ha de tenir almenys 10 caràcters.',
            'description.max' => 'La descripció no pot passar de 500 caràcters.',
            'duration_minutes.required' => 'Cal indicar la durada.',
            'duration_minutes.integer' => 'La durada ha de ser un nombre de minuts.',
            'duration_minutes.between' => 'La durada ha d\'estar entre 15 i 480 minuts.',
            'vehicle_types.required' => 'Cal triar almenys un tipus de vehicle.',
            'vehicle_types.min' => 'Cal triar almenys un tipus de vehicle.',
            'vehicle_types.*.in' => 'El tipus de vehicle no és vàlid.',
            'vehicle_types.*.distinct' => 'El tipus de vehicle està repetit.',
            'active.required' => 'Cal indicar si el servei està actiu.',
            'active.boolean' => 'L\'estat del servei no és vàlid.',
        ];
    }

    /** Identificador únic per a l'URL i les fotografies: «canvi-doli», «canvi-doli-2»… */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'servei';
        $slug = $base;
        for ($i = 2; Service::where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }

    /** GET /api/admin/services: tots els serveis (també els inactius), amb el nombre de cites. */
    public function index(): JsonResponse
    {
        $services = Service::query()->withCount('appointments')->orderBy('id')->get();

        return response()->json(['data' => $services->map(fn (Service $s) => $this->present($s))]);
    }

    /** POST /api/admin/services */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        $service = Service::create([
            'slug' => $this->uniqueSlug($data['name']),
            'name' => trim($data['name']),
            'description' => trim($data['description']),
            'vehicle_types' => array_values($data['vehicle_types']),
            'duration_minutes' => $data['duration_minutes'],
            'active' => $data['active'],
        ]);

        return response()->json(['data' => $this->present($service)], 201);
    }

    /** PUT /api/admin/services/{service}: l'identificador (slug) no canvia mai. */
    public function update(Request $request, Service $service): JsonResponse
    {
        $data = $request->validate($this->rules($service), $this->messages());

        $service->update([
            'name' => trim($data['name']),
            'description' => trim($data['description']),
            'vehicle_types' => array_values($data['vehicle_types']),
            'duration_minutes' => $data['duration_minutes'],
            'active' => $data['active'],
        ]);

        return response()->json(['data' => $this->present($service)]);
    }

    /** DELETE /api/admin/services/{service}: només si no té cap cita. */
    public function destroy(Service $service): JsonResponse
    {
        if ($service->appointments()->exists()) {
            return response()->json([
                'message' => 'Aquest servei ja té cites i no es pot esborrar. Desactiva\'l perquè deixi de sortir al web.',
            ], 409);
        }

        $service->delete();

        return response()->json(['data' => ['ok' => true]]);
    }
}
