<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailabilityRequest;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class AvailabilityController extends Controller
{
    /** GET /api/availability?date=AAAA-MM-DD&service_id=1 */
    public function index(AvailabilityRequest $request, AvailabilityService $availability): JsonResponse
    {
        $date = CarbonImmutable::createFromFormat('Y-m-d', $request->validated('date'));

        return response()->json([
            'date' => $date->toDateString(),
            'slots' => $availability->availability($date),
        ]);
    }

    /** GET /api/admin/availability: igual que la pública, però amb l'antelació mínima del personal. */
    public function staff(AvailabilityRequest $request, AvailabilityService $availability): JsonResponse
    {
        $date = CarbonImmutable::createFromFormat('Y-m-d', $request->validated('date'));

        return response()->json([
            'date' => $date->toDateString(),
            'slots' => $availability->availability($date, (int) config('taller.staff_min_days_ahead')),
        ]);
    }
}
