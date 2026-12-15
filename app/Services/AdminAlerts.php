<?php

namespace App\Services;

use App\Models\Bus;
use App\Models\BusOperation;
use App\Models\BusSchedule;
use App\Models\ReportFeedback;

/**
 * "Needs attention" items for the admin: the Dashboard chips and the
 * topbar bell use this one list, so both always agree.
 * Worked out once per request (registered as a singleton).
 */
class AdminAlerts
{
    /** Minutes past the schedule's end before a running trip is flagged. */
    const LATE_MINUTES = 30;

    private ?array $items = null;

    /**
     * Items with a count above 0: count, label, icon, url.
     */
    public function items(): array
    {
        if ($this->items !== null) {
            return $this->items;
        }

        $now = now();

        // Running trips 30+ min past their schedule (driver forgot Complete Trip?)
        $lateTrips = BusOperation::with('schedule')
            ->where('OperationStatus', 'Active')
            ->get()
            ->filter(function ($trip) use ($now) {
                $minutes = $trip->minutesOverdue($now);

                return $minutes !== null && $minutes >= self::LATE_MINUTES;
            })
            ->count();

        // Today's Active schedules: stops and assigned drivers
        $today = BusSchedule::where('Day', $now->format('l'))
            ->where('Status', 'Active')
            ->withCount(['busRoutes', 'driverSchedules'])
            ->get();

        $items = [
            [
                'count' => $lateTrips,
                'label' => 'Trips running ' . self::LATE_MINUTES . '+ min past their schedule',
                'icon'  => 'bi-hourglass-split',
                'url'   => route('dashboard') . '#live-now',
            ],
            [
                'count' => ReportFeedback::where('ReportFeedbackType', '!=', 'Feedback')
                    ->whereDate('CreatedDate', $now->toDateString())
                    ->count(),
                'label' => 'Issue reports today',
                'icon'  => 'bi-flag',
                'url'   => route('reports-feedback.index'),
            ],
            [
                'count' => $today->where('bus_routes_count', '<', 2)->count(),
                'label' => "Today's schedules without enough stops",
                'icon'  => 'bi-signpost-2',
                'url'   => route('bus-routes.index', ['filter' => 'nostops']),
            ],
            [
                'count' => $today->where('driver_schedules_count', 0)->count(),
                'label' => "Today's schedules with no assigned driver",
                'icon'  => 'bi-person-badge',
                'url'   => route('drivers.index'),
            ],
            [
                'count' => Bus::where('BusStatus', '!=', 'Active')->count(),
                'label' => 'Buses Not in Service',
                'icon'  => 'bi-tools',
                'url'   => route('buses.index'),
            ],
        ];

        return $this->items = array_values(array_filter($items, fn ($item) => $item['count'] > 0));
    }

    /** Total for the bell badge. */
    public function total(): int
    {
        return array_sum(array_column($this->items(), 'count'));
    }
}