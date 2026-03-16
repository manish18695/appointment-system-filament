<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
    ) {}

    /**
     * POST /api/bookings
     *
     * Creates a confirmed booking.
     * Returns 201 on success, 409 on conflict, 422 on validation failure.
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        try {
            $booking = $this->bookingService->createBooking($request->validated());
        } catch (ConflictHttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        } catch (UnprocessableEntityHttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Booking confirmed.',
            'data'    => [
                'id'               => $booking->id,
                'booking_reference'=> $booking->booking_reference,
                'name'             => $booking->name,
                'email'            => $booking->email,
                'service'          => $booking->service->name,
                'slot_start_time'  => $booking->slot_start_time->toDateTimeString(),
                'slot_end_time'    => $booking->slot_end_time->toDateTimeString(),
                'status'           => $booking->status,
            ],
        ], 201);
    }
}
