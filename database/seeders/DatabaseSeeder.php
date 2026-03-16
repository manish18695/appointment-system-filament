<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Holiday;
use App\Models\OpeningHour;
use App\Models\Service;
use App\Models\ServiceBreak;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Services ───────────────────────────────────────────────────────
        $servicesData = [
            [
                'name'         => 'Haircut',
                'description'  => 'Classic haircut with wash and style.',
                'duration'     => 30,
                'price'        => 350.00,
                'max_capacity' => 1,
                'buffer_time'  => 10,
                'is_active'    => true,
            ],
            [
                'name'         => 'Full Body Massage',
                'description'  => 'Relaxing 60-minute full body massage therapy.',
                'duration'     => 60,
                'price'        => 1200.00,
                'max_capacity' => 2,
                'buffer_time'  => 15,
                'is_active'    => true,
            ],
            [
                'name'         => 'Business Consultation',
                'description'  => 'One-on-one business strategy consultation.',
                'duration'     => 45,
                'price'        => 2500.00,
                'max_capacity' => 1,
                'buffer_time'  => 5,
                'is_active'    => true,
            ],
            [
                'name'         => 'Manicure & Pedicure',
                'description'  => 'Full nail care treatment.',
                'duration'     => 60,
                'price'        => 800.00,
                'max_capacity' => 3,
                'buffer_time'  => 10,
                'is_active'    => true,
            ],
            [
                'name'         => 'Dental Checkup',
                'description'  => 'Routine dental examination and cleaning.',
                'duration'     => 30,
                'price'        => 500.00,
                'max_capacity' => 1,
                'buffer_time'  => 15,
                'is_active'    => false, // Inactive service to test global scope
            ],
        ];

        $services = collect($servicesData)->map(
            fn ($data) => Service::withoutGlobalScopes()->create($data)
        );

        // ── 2. Opening Hours (Mon–Sat for all services) ───────────────────────
        $workDays = [1, 2, 3, 4, 5, 6]; // Monday to Saturday

        foreach ($services->take(4) as $service) {
            foreach ($workDays as $day) {
                OpeningHour::create([
                    'service_id'  => $service->id,
                    'day_of_week' => $day,
                    'open_time'   => '09:00:00',
                    'close_time'  => '18:00:00',
                ]);
            }
        }

        // ── 3. Breaks (lunch break daily for all active services) ─────────────
        foreach ($services->take(4) as $service) {
            ServiceBreak::create([
                'service_id'  => $service->id,
                'label'       => 'Lunch Break',
                'day_of_week' => null, // Every day
                'start_time'  => '13:00:00',
                'end_time'    => '14:00:00',
            ]);
        }

        // Extra break for consultation on Mondays only
        $consultation = $services->firstWhere('name', 'Business Consultation');
        ServiceBreak::create([
            'service_id'  => $consultation->id,
            'label'       => 'Team Standup',
            'day_of_week' => 1, // Monday
            'start_time'  => '10:00:00',
            'end_time'    => '10:30:00',
        ]);

        // ── 4. Holidays (next 2 weeks) ────────────────────────────────────────
        $holidayDates = [
            Carbon::now()->addDays(3)->toDateString(),
            Carbon::now()->addDays(10)->toDateString(),
        ];

        $holidayNames = ['Republic Day Observed', 'Local Festival Day'];

        foreach ($services->take(4) as $service) {
            foreach ($holidayDates as $i => $date) {
                Holiday::create([
                    'service_id' => $service->id,
                    'name'       => $holidayNames[$i],
                    'date'       => $date,
                ]);
            }
        }

        // ── 5. Bookings (10+ spread over the next 2 weeks) ───────────────────
        $clients = [
            ['name' => 'Aarav Sharma',   'email' => 'aarav@example.com'],
            ['name' => 'Priya Mehta',    'email' => 'priya@example.com'],
            ['name' => 'Rohan Verma',    'email' => 'rohan@example.com'],
            ['name' => 'Sneha Patel',    'email' => 'sneha@example.com'],
            ['name' => 'Vikram Singh',   'email' => 'vikram@example.com'],
            ['name' => 'Divya Nair',     'email' => 'divya@example.com'],
            ['name' => 'Arjun Reddy',    'email' => 'arjun@example.com'],
            ['name' => 'Kavya Iyer',     'email' => 'kavya@example.com'],
            ['name' => 'Manish Joshi',   'email' => 'manish@example.com'],
            ['name' => 'Riya Kapoor',    'email' => 'riya@example.com'],
            ['name' => 'Saurabh Gupta',  'email' => 'saurabh@example.com'],
            ['name' => 'Tanvi Desai',    'email' => 'tanvi@example.com'],
        ];

        // Slot times to spread bookings — avoid lunch break and holidays
        $slotTimes = ['09:00', '09:40', '10:20', '11:00', '11:40', '14:00', '14:40', '15:20', '16:00'];

        $bookingIndex = 0;
        foreach ($services->take(4) as $service) {
            for ($dayOffset = 1; $dayOffset <= 14; $dayOffset++) {
                $date = Carbon::now()->addDays($dayOffset);

                // Skip Sunday (0) and holidays
                if ($date->dayOfWeek === 0) continue;
                if (in_array($date->toDateString(), $holidayDates)) continue;

                // Create 1 booking per service every other day
                if ($dayOffset % 2 !== 0) continue;

                $client    = $clients[$bookingIndex % count($clients)];
                $slotStart = Carbon::parse($date->toDateString() . ' ' . $slotTimes[$bookingIndex % count($slotTimes)]);
                $slotEnd   = $slotStart->copy()->addMinutes($service->duration);

                Booking::create([
                    'service_id'      => $service->id,
                    'name'            => $client['name'],
                    'email'           => $client['email'],
                    'slot_start_time' => $slotStart,
                    'slot_end_time'   => $slotEnd,
                    'status'          => ['confirmed', 'confirmed', 'confirmed', 'completed', 'cancelled'][$bookingIndex % 5],
                ]);

                $bookingIndex++;
            }
        }

        // ── 6. Some bookings for today ────────────────────────────────────────
        $today = now();
        if ($today->dayOfWeek !== 0) {
            Booking::create([
                'service_id'      => $services[0]->id,
                'name'            => 'Today Client',
                'email'           => 'today@example.com',
                'slot_start_time' => $today->copy()->setTime(9, 0),
                'slot_end_time'   => $today->copy()->setTime(9, 30),
                'status'          => 'confirmed',
            ]);

            Booking::create([
                'service_id'      => $services[1]->id,
                'name'            => 'Today Client 2',
                'email'           => 'today2@example.com',
                'slot_start_time' => $today->copy()->setTime(10, 15),
                'slot_end_time'   => $today->copy()->setTime(11, 15),
                'status'          => 'confirmed',
            ]);
        }
    }
}
