<?php

namespace App\Services;

use App\Models\Service;
use Carbon\Carbon;
use Carbon\CarbonInterval;
use Illuminate\Support\Collection;

/**
 * SlotGeneratorService
 *
 * Given a service and a date, computes all available booking slots.
 * This is the core business logic of the scheduling system.
 *
 * Algorithm:
 * 1. Find the opening hours for the given day of week.
 * 2. Step through the opening window in increments of (duration + buffer_time).
 * 3. For each candidate slot, check:
 *    a. Is the date a holiday for this service? → skip all slots.
 *    b. Does the slot overlap with any break window? → skip slot.
 *    c. Does the slot end within the closing time? → skip if it overruns.
 * 4. Query the DB once for all existing confirmed bookings for that day,
 *    map them by slot_start_time, and compute available capacity per slot.
 * 5. Return only slots with available_capacity > 0.
 */
class SlotGeneratorService
{
    /**
     * @param  Service  $service   Must have openingHours, breaks, holidays eagerly loaded.
     * @param  string   $date      Format: Y-m-d
     * @return Collection<array>   Each item: [start_time, end_time, available_capacity, total_capacity]
     */
    public function generate(Service $service, string $date): Collection
    {
        $carbon = Carbon::parse($date);
        $dayOfWeek = (int) $carbon->dayOfWeek; // 0=Sun..6=Sat

        // Step 1: Find opening hours for this day
        $openingHour = $service->openingHours
            ->firstWhere('day_of_week', $dayOfWeek);

        if (! $openingHour) {
            return collect(); // Service is closed on this day
        }

        // Step 2: Check if the date is a holiday
        $isHoliday = $service->holidays
            ->contains(fn ($h) => $h->date->toDateString() === $date);

        if ($isHoliday) {
            return collect(); // Closed for holiday
        }

        // Step 3: Collect breaks applicable for this day
        $breaksForDay = $service->breaks->filter(function ($break) use ($dayOfWeek) {
            // Break applies if day_of_week is null (every day) or matches
            return is_null($break->day_of_week) || $break->day_of_week === $dayOfWeek;
        });

        // Step 4: Query existing confirmed bookings for this service on this date (single query)
        $existingBookings = $service->bookings()
            ->confirmed()
            ->whereDate('slot_start_time', $date)
            ->select(['slot_start_time'])
            ->get()
            ->groupBy(fn ($b) => Carbon::parse($b->slot_start_time)->format('H:i'));

        // Step 5: Generate all candidate slots
        $slotDuration  = $service->duration;    // minutes
        $bufferTime    = $service->buffer_time; // minutes
        $maxCapacity   = $service->max_capacity;
        $stepMinutes   = $slotDuration + $bufferTime;

        $openTime  = Carbon::parse($date . ' ' . $openingHour->open_time);
        $closeTime = Carbon::parse($date . ' ' . $openingHour->close_time);

        $slots = collect();
        $cursor = $openTime->copy();

        while (true) {
            $slotStart = $cursor->copy();
            $slotEnd   = $cursor->copy()->addMinutes($slotDuration);

            // Slot must end by or at closing time
            if ($slotEnd->gt($closeTime)) {
                break;
            }

            // Check for break overlaps
            $overlapsBreak = $breaksForDay->contains(function ($break) use ($slotStart, $slotEnd, $date) {
                $breakStart = Carbon::parse($date . ' ' . $break->start_time);
                $breakEnd   = Carbon::parse($date . ' ' . $break->end_time);

                // Overlap condition: slot starts before break ends AND slot ends after break starts
                return $slotStart->lt($breakEnd) && $slotEnd->gt($breakStart);
            });

            if (! $overlapsBreak) {
                $startKey        = $slotStart->format('H:i');
                $bookingCount    = isset($existingBookings[$startKey]) ? $existingBookings[$startKey]->count() : 0;
                $availableCount  = $maxCapacity - $bookingCount;

                $slots->push([
                    'start_time'         => $slotStart->format('H:i'),
                    'end_time'           => $slotEnd->format('H:i'),
                    'available_capacity' => max(0, $availableCount),
                    'total_capacity'     => $maxCapacity,
                ]);
            }

            $cursor->addMinutes($stepMinutes);
        }

        // Return only slots with availability
        return $slots->filter(fn ($slot) => $slot['available_capacity'] > 0)->values();
    }
}
