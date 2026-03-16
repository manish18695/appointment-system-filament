<?php

namespace App\Filament\Widgets;

use App\Models\Booking;
use App\Models\Service;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

/**
 * Tier 3 — Custom Filament Dashboard Widget.
 * Shows: today's booking count, next upcoming booking, and total revenue for today.
 */
class BookingStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $today = now()->toDateString();

        // Today's confirmed booking count
        $todayCount = Booking::confirmed()
            ->whereDate('slot_start_time', $today)
            ->count();

        // Next upcoming booking (soonest in the future)
        $nextBooking = Booking::confirmed()
            ->where('slot_start_time', '>', now())
            ->with('service')
            ->orderBy('slot_start_time')
            ->first();

        $nextBookingLabel = $nextBooking
            ? $nextBooking->service->name . ' — ' . $nextBooking->slot_start_time->format('H:i')
            : 'No upcoming bookings';

        // Total revenue today: sum of service prices for confirmed bookings
        $todayRevenue = Booking::confirmed()
            ->whereDate('slot_start_time', $today)
            ->join('services', 'bookings.service_id', '=', 'services.id')
            ->sum('services.price');

        // Trend: bookings this week vs last week
        $thisWeekCount = Booking::confirmed()
            ->whereBetween('slot_start_time', [now()->startOfWeek(), now()->endOfWeek()])
            ->count();

        $lastWeekCount = Booking::confirmed()
            ->whereBetween('slot_start_time', [
                now()->subWeek()->startOfWeek(),
                now()->subWeek()->endOfWeek(),
            ])
            ->count();

        $weekTrend = $lastWeekCount > 0
            ? round((($thisWeekCount - $lastWeekCount) / $lastWeekCount) * 100, 1)
            : 0;

        return [
            Stat::make("Today's Bookings", $todayCount)
                ->description('Confirmed appointments today')
                ->descriptionIcon('heroicon-m-calendar')
                ->color('primary'),

            Stat::make('Next Appointment', $nextBookingLabel)
                ->description($nextBooking ? $nextBooking->slot_start_time->format('D, d M Y') : 'Schedule clear')
                ->descriptionIcon('heroicon-m-clock')
                ->color('info'),

            Stat::make("Today's Revenue", '₹' . number_format((float) $todayRevenue, 2))
                ->description('From confirmed bookings')
                ->descriptionIcon('heroicon-m-currency-rupee')
                ->color('success'),

            Stat::make('This Week', $thisWeekCount . ' bookings')
                ->description(($weekTrend >= 0 ? '+' : '') . $weekTrend . '% vs last week')
                ->descriptionIcon($weekTrend >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($weekTrend >= 0 ? 'success' : 'danger'),
        ];
    }
}
