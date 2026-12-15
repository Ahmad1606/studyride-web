<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusSchedule;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Bus Routes for the student app.
 *
 * A "route" here = one ordered list of stops. Active schedules that use
 * exactly the same stops in the same order are grouped into one route,
 * so the student sees each path once, with its full timetable.
 */
class BusRouteController extends Controller
{
    private const DAY_ORDER = [
        'Monday' => 1,
        'Tuesday' => 2,
        'Wednesday' => 3,
        'Thursday' => 4,
        'Friday' => 5,
        'Saturday' => 6,
        'Sunday' => 7,
    ];

    /**
     * GET /api/bus-routes
     * One item per distinct stop list, each with its stops and schedules.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Bus routes retrieved successfully.',
            'data' => $this->buildLines()->values(),
        ]);
    }

    /**
     * GET /api/bus-routes/{scheduleId}
     * The route (group) that this Active schedule belongs to.
     * Used by Live Tracking ("View route") and pull-to-refresh on detail.
     */
    public function show($id): JsonResponse
    {
        $line = $this->buildLines()->first(function (array $line) use ($id) {
            return collect($line['Schedules'])->contains('ScheduleID', (int) $id);
        });

        if (!$line) {
            return response()->json([
                'success' => false,
                'message' => 'Bus route not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bus route retrieved successfully.',
            'data' => $line,
        ]);
    }

    /**
     * Group Active schedules by their ordered stop list.
     * Schedules with no stops yet are skipped (nothing to show).
     */
    private function buildLines(): Collection
    {
        $schedules = BusSchedule::with('bus:BusID,BusPlateNo')
            ->where('Status', 'Active')
            ->get()
            ->keyBy('ScheduleID');

        if ($schedules->isEmpty()) {
            return collect();
        }

        $stopsBySchedule = DB::table('bus_routes')
            ->join('routes', 'routes.RouteID', '=', 'bus_routes.RouteID')
            ->whereIn('bus_routes.ScheduleID', $schedules->keys())
            ->orderBy('bus_routes.ScheduleID')
            ->orderBy('bus_routes.RouteSequence')
            ->select(
                'bus_routes.ScheduleID',
                'bus_routes.BusRouteID',
                'bus_routes.RouteSequence',
                'routes.RouteID',
                'routes.RouteName',
                'routes.Latitude',
                'routes.Longitude'
            )
            ->get()
            ->groupBy('ScheduleID');

        $groups = [];

        foreach ($stopsBySchedule as $scheduleId => $stops) {
            // Same stops in the same order -> same key, e.g. "3-5-7".
            $key = $stops->pluck('RouteID')->implode('-');

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'stops' => $stops,
                    'schedules' => [],
                ];
            }

            $groups[$key]['schedules'][] = $schedules[$scheduleId];
        }

        $lines = collect($groups)->map(function (array $group, $key) {
            $stops = $group['stops'];
            $first = $stops->first()->RouteName;
            $last = $stops->last()->RouteName;

            $trips = collect($group['schedules'])
                ->map(fn ($schedule) => $this->formatTrip($schedule))
                ->sortBy(fn ($trip) => sprintf('%d %s', $trip['DayOrder'], $trip['Start24']))
                ->values();

            $minutes = $trips->pluck('Minutes');

            return [
                'RouteKey' => $key,
                'Name' => $stops->count() > 1 ? $first . ' → ' . $last : $first,
                'FromStop' => $first,
                'ToStop' => $last,
                'StopCount' => $stops->count(),
                'Duration' => $this->durationRange($minutes->min(), $minutes->max()),
                'Stops' => $stops->map(fn ($stop) => [
                    'BusRouteID' => $stop->BusRouteID,
                    'RouteSequence' => $stop->RouteSequence,
                    'RouteID' => $stop->RouteID,
                    'RouteName' => $stop->RouteName,
                    'Latitude' => $stop->Latitude,
                    'Longitude' => $stop->Longitude,
                ])->values(),
                'Schedules' => $trips
                    ->map(fn ($trip) => collect($trip)->except(['DayOrder', 'Minutes'])->all())
                    ->values(),
                // Sort helper: earliest departure time of the day.
                '_first' => $trips->min('Start24'),
            ];
        });

        return $lines
            ->sortBy(fn ($line) => $line['_first'] . ' ' . $line['Name'])
            ->map(fn ($line) => collect($line)->except('_first')->all())
            ->values();
    }

    /**
     * One schedule as a trip in the route's timetable.
     */
    private function formatTrip($schedule): array
    {
        $start = Carbon::parse($schedule->StartTime);
        $end = Carbon::parse($schedule->EndTime);

        // Schedules that end after midnight (e.g. 8:00 PM - 12:00 AM).
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return [
            'ScheduleID' => $schedule->ScheduleID,
            'ScheduleName' => $schedule->ScheduleName,
            'Day' => $schedule->Day,
            'StartTime' => $start->format('g:i A'),
            'EndTime' => $end->format('g:i A'),
            'Start24' => $start->format('H:i'),
            'BusPlateNo' => optional($schedule->bus)->BusPlateNo,
            'DayOrder' => self::DAY_ORDER[$schedule->Day] ?? 8,
            'Minutes' => $start->diffInMinutes($end),
        ];
    }

    /**
     * "1h 30m", or "45m – 1h 30m" when trips on this route differ.
     */
    private function durationRange(?int $min, ?int $max): string
    {
        if ($min === null) {
            return '-';
        }

        return $min === $max
            ? $this->minutesLabel($min)
            : $this->minutesLabel($min) . ' – ' . $this->minutesLabel($max);
    }

    private function minutesLabel(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        if ($hours > 0 && $remaining > 0) {
            return $hours . 'h ' . $remaining . 'm';
        }

        return $hours > 0 ? $hours . 'h' : $remaining . 'm';
    }
}