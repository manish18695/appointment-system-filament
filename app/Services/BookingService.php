<?php

namespace App\Services;

use App\Jobs\SendBookingConfirmationEmail;
use App\Models\Booking;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * BookingService
 *
 * Handles all business-rule validation and creation of bookings.
 * The actual slot-validation logic (holiday, break, opening hours) mirrors
 * SlotGeneratorService but is re-validated here within a transaction to be safe.
 *
 * Race-condition handling (Tier 3):
 * We wrap the capacity check and INSERT inside a DB transaction and use
 * lockForUpdate() when counting existing bookings. This acquires a row-level
 * exclusive lock so that two concurrent requests cannot both read "1 slot left"
 * and both commit — the second transaction will block until the first commits,
 * then re-count and find 0 spots remaining.
 */
class BookingService
{
    public function __construct(
        private readonly SlotGeneratorService $slotGenerator,
    ) {}

    /**
     * Create a booking after validating all business rules.
     *
     * @throws NotFoundHttpException          Service not found (404)
     * @throws UnprocessableEntityHttpException Invalid slot (422)
     * @throws ConflictHttpException           Slot full or conflict (409)
     */
    public function createBooking(array $data): Booking
    {
        /** @var Service $service */
        $service = Service::withoutGlobalScopes()
            ->with(['openingHours', 'breaks', 'holidays'])
            ->findOrFail($data['service_id']);

        if (! $service->is_active) {
            throw new NotFoundHttpException('Service not found.');
        }

        $slotStart = Carbon::parse($data['slot_start_time']);
        $slotEnd   = $slotStart->copy()->addMinutes($service->duration);
        $date      = $slotStart->toDateString();
        $dayOfWeek = (int) $slotStart->dayOfWeek;

        // ── 1. Check holiday ─────────────────────────────────────────────────
        $isHoliday = $service->holidays
            ->contains(fn ($h) => $h->date->toDateString() === $date);

        if ($isHoliday) {
            throw new UnprocessableEntityHttpException('This date is a holiday for the selected service.');
        }

        // ── 2. Check opening hours ────────────────────────────────────────────
        $openingHour = $service->openingHours->firstWhere('day_of_week', $dayOfWeek);

        if (! $openingHour) {
            throw new UnprocessableEntityHttpException('The service is not available on this day.');
        }

        $openTime  = Carbon::parse($date . ' ' . $openingHour->open_time);
        $closeTime = Carbon::parse($date . ' ' . $openingHour->close_time);

        if ($slotStart->lt($openTime) || $slotEnd->gt($closeTime)) {
            throw new UnprocessableEntityHttpException('The requested slot is outside opening hours.');
        }

        // ── 3. Validate slot aligns to the grid ───────────────────────────────
        $stepMinutes = $service->duration + $service->buffer_time;
        $diffMinutes = $openTime->diffInMinutes($slotStart);

        if ($diffMinutes % $stepMinutes !== 0) {
            throw new UnprocessableEntityHttpException('The requested slot time is invalid.');
        }

        // ── 4. Check breaks ───────────────────────────────────────────────────
        $breaksForDay = $service->breaks->filter(function ($break) use ($dayOfWeek) {
            return is_null($break->day_of_week) || $break->day_of_week === $dayOfWeek;
        });

        $overlapsBreak = $breaksForDay->contains(function ($break) use ($slotStart, $slotEnd, $date) {
            $breakStart = Carbon::parse($date . ' ' . $break->start_time);
            $breakEnd   = Carbon::parse($date . ' ' . $break->end_time);

            return $slotStart->lt($breakEnd) && $slotEnd->gt($breakStart);
        });

        if ($overlapsBreak) {
            throw new UnprocessableEntityHttpException('The requested slot falls within a break period.');
        }

        // ── 5. Capacity check + INSERT inside a transaction (race condition safe) ──
        return DB::transaction(function () use ($service, $data, $slotStart, $slotEnd) {
            // lockForUpdate() acquires an exclusive row lock on matching rows,
            // forcing concurrent transactions to wait before proceeding.
            $currentCount = Booking::forSlot($service->id, $slotStart->toDateTimeString())
                ->lockForUpdate()
                ->count();

            if ($currentCount >= $service->max_capacity) {
                throw new ConflictHttpException('This slot is fully booked. Please choose another time.');
            }

            $booking = Booking::create([
                'service_id'      => $service->id,
                'name'            => $data['name'],
                'email'           => $data['email'],
                'slot_start_time' => $slotStart,
                'slot_end_time'   => $slotEnd,
                'status'          => 'confirmed',
                'notes'           => $data['notes'] ?? null,
            ]);

            // Dispatch queued email (Tier 3)
            SendBookingConfirmationEmail::dispatch($booking->load('service'));

            return $booking;
        });
    }
}
