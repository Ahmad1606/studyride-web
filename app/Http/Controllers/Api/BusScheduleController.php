<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusSchedule;
use Illuminate\Http\JsonResponse;

class BusScheduleController extends Controller
{
    /**
     * GET /api/bus-schedules
     * All schedules (Active and Inactive) for the student app, Monday -> Sunday,
     * then by start time. The app shows today's Inactive ones as "Cancelled".
     *
     * bus = planned bus, null when "No fixed bus" (driver picks at Start Trip).
     * Extra fields: IsToday, RunningCount (active trips on this schedule now).
     */
    public function index(): JsonResponse
    {
        $today = now()->format('l');

        $schedules = BusSchedule::with([
            'bus' => function ($query) {
                $query->select([
                    'BusID',
                    'BusPlateNo',
                    'BusCampusLocation',
                    'Capacity',
                    'BusStatus',
                ]);
            },
            'busRoutes' => function ($query) {
                $query->select([
                    'BusRouteID',
                    'RouteSequence',
                    'ScheduleID',
                    'RouteID',
                ])->orderBy('RouteSequence')->orderBy('BusRouteID');
            },
            'busRoutes.route' => function ($query) {
                $query->select([
                    'RouteID',
                    'RouteName',
                    'Latitude',
                    'Longitude',
                ]);
            },
        ])
            ->withCount([
                'busOperations as RunningCount' => function ($query) {
                    $query->where('OperationStatus', 'Active');
                },
            ])
            ->orderByRaw("FIELD(Day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')")
            ->orderBy('StartTime')
            ->get()
            ->each(function ($schedule) use ($today) {
                $schedule->setAttribute(
                    'IsToday',
                    strcasecmp(trim((string) $schedule->Day), $today) === 0
                );
            });

        return response()->json([
            'success' => true,
            'message' => 'Bus schedules retrieved successfully.',
            'data' => $schedules,
        ]);
    }
}