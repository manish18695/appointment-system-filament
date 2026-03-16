<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\SlotGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SlotController extends Controller
{
    public function __construct(
        private readonly SlotGeneratorService $slotGenerator,
    ) {}

    /**
     * GET /api/slots?service_id=1&date=2025-10-15
     *
     * Returns all available slots for a service on a given date.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'service_id' => ['required', 'integer'],
            'date'       => ['required', 'date_format:Y-m-d'],
        ]);

        // Eager-load everything needed for slot generation (no N+1)
        $service = Service::with(['openingHours', 'breaks', 'holidays', 'bookings' => function ($q) use ($request) {
            $q->confirmed()->whereDate('slot_start_time', $request->date);
        }])->findOrFail($request->integer('service_id'));

        $slots = $this->slotGenerator->generate($service, $request->date);

        return response()->json([
            'data' => [
                'service_id'   => $service->id,
                'service_name' => $service->name,
                'date'         => $request->date,
                'slots'        => $slots->values(),
            ],
        ]);
    }
}
