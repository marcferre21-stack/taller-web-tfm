<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    /** GET /api/services: serveis actius per mostrar a la web pública. */
    public function index(): JsonResponse
    {
        $services = Service::query()
            ->where('active', true)
            ->orderBy('id')
            ->get(['id', 'slug', 'name', 'description', 'vehicle_types', 'duration_minutes']);

        return response()->json(['data' => $services]);
    }
}
