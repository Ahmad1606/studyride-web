<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BusOperation;
use App\Models\BusSchedule;
use App\Models\DriverSchedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriverScheduleController extends Controller
{
    private const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    // Same rule as admin "Needs Stops" (< 2) and DriverOperationController.
    private const MIN_STOPS = 2;

    /**
     * GET /api/driver/schedules
     *
     * The plan: schedules assigned to the logged-in driver (driver_schedules).
     * Today's schedules first, then Monday -> Sunday and start time.
     * Trip counts use bus_operations.UserID (plan vs actual).
     */
    public function index(Request $request)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $user = $request->user();
        $today = now()->format('l');

        $driverSchedules = DriverSchedule::with('schedule.bus')
            ->where('UserID', $user->UserID)
            ->get()
            ->filter(function ($driverSchedule) {
                return $driverSchedule->schedule !== null;
            });

        $scheduleIds = $driverSchedules->pluck('ScheduleID')->all();

        $stopCounts = $this->stopCounts($scheduleIds);
        $runningCounts = $this->runningCounts($scheduleIds);
        $myTripsToday = $this->myCompletedToday($user->UserID, $scheduleIds);

        $data = $driverSchedules
            ->map(function ($driverSchedule) use ($stopCounts, $runningCounts, $myTripsToday, $today) {
                $id = $driverSchedule->ScheduleID;

                return $this->formatSchedule(
                    $driverSchedule->schedule,
                    $driverSchedule->DriverScheduleID,
                    (int) ($stopCounts[$id] ?? 0),
                    (int) ($myTripsToday[$id] ?? 0),
                    (int) ($runningCounts[$id] ?? 0),
                    $today
                );
            })
            ->sort(function ($a, $b) {
                if ($a['IsToday'] !== $b['IsToday']) {
                    return $a['IsToday'] ? -1 : 1;
                }

                if ($a['DayOrder'] !== $b['DayOrder']) {
                    return $a['DayOrder'] <=> $b['DayOrder'];
                }

                return strcmp((string) $a['StartTime'], (string) $b['StartTime']);
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Driver schedules retrieved successfully.',
            'data' => $data,
        ], 200);
    }

    /**
     * GET /api/driver/today
     *
     * Every Active schedule running today, assigned or not, so the driver
     * can start their own trip or cover one. Each row says whether the
     * driver can start it now and why not.
     * TimeStatus (Upcoming / Due / Ended) is a warning only.
     */
    public function today(Request $request)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $user = $request->user();
        $now = now();
        $today = $now->format('l');

        $schedules = BusSchedule::with('bus')
            ->where('Status', 'Active')
            ->whereRaw('LOWER(TRIM(Day)) = ?', [strtolower($today)])
            ->orderBy('StartTime')
            ->get();

        $scheduleIds = $schedules->pluck('ScheduleID')->all();

        // ScheduleID => DriverScheduleID for the ones assigned to this driver.
        $assigned = DriverSchedule::where('UserID', $user->UserID)
            ->whereIn('ScheduleID', $scheduleIds)
            ->pluck('DriverScheduleID', 'ScheduleID');

        $stopCounts = $this->stopCounts($scheduleIds);
        $runningCounts = $this->runningCounts($scheduleIds);
        $myTripsToday = $this->myCompletedToday($user->UserID, $scheduleIds);

        $myActive = BusOperation::where('UserID', $user->UserID)
            ->where('OperationStatus', 'Active')
            ->first();

        $busyBusIds = BusOperation::where('OperationStatus', 'Active')
            ->whereNotNull('BusID')
            ->pluck('BusID')
            ->all();

        $freeBuses = Bus::where('BusStatus', 'Active')
            ->whereNotIn('BusID', $busyBusIds)
            ->count();

        $data = $schedules
            ->map(function ($schedule) use ($assigned, $stopCounts, $runningCounts, $myTripsToday, $today, $now, $myActive, $freeBuses) {
                $id = $schedule->ScheduleID;
                $stopCount = (int) ($stopCounts[$id] ?? 0);

                $row = $this->formatSchedule(
                    $schedule,
                    $assigned[$id] ?? null,
                    $stopCount,
                    (int) ($myTripsToday[$id] ?? 0),
                    (int) ($runningCounts[$id] ?? 0),
                    $today
                );

                $row = array_merge($row, $this->timeStatus($schedule, $now));

                $mine = $myActive && (int) $myActive->ScheduleID === (int) $id;

                if ($myActive) {
                    $canStart = false;
                    $reason = $mine
                        ? 'Your trip on this schedule is running.'
                        : 'Finish your current trip first.';
                } elseif ($stopCount < self::MIN_STOPS) {
                    $canStart = false;
                    $reason = 'This schedule needs at least 2 stops. Ask the admin to add them.';
                } elseif ($freeBuses === 0) {
                    $canStart = false;
                    $reason = 'No bus is free right now.';
                } else {
                    $canStart = true;
                    $reason = null;
                }

                $row['MyTripRunning'] = $mine;
                $row['CanStart'] = $canStart;
                $row['Reason'] = $reason;

                return $row;
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Today\'s schedules retrieved successfully.',
            'data' => [
                'Date' => $now->toDateString(),
                'Day' => $today,
                'FreeBuses' => $freeBuses,
                // Start radius (Enabled false = demo, start anywhere).
                'StartRadius' => DriverOperationController::startRadius(),
                'ActiveOperationID' => optional($myActive)->OperationID,
                'Schedules' => $data,
            ],
        ], 200);
    }

    /**
     * GET /api/driver/schedules/{scheduleId}
     *
     * One schedule (by ScheduleID, so covering drivers can open it too)
     * with its ordered stops and the buses running it right now.
     */
    public function show(Request $request, $scheduleId)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $user = $request->user();
        $now = now();

        $schedule = BusSchedule::with('bus')->find($scheduleId);

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Schedule not found.',
            ], 404);
        }

        // BusRouteID breaks ties so the order always matches DriverOperationController.
        $stops = DB::table('bus_routes')
            ->join('routes', 'routes.RouteID', '=', 'bus_routes.RouteID')
            ->where('bus_routes.ScheduleID', $schedule->ScheduleID)
            ->orderBy('bus_routes.RouteSequence')
            ->orderBy('bus_routes.BusRouteID')
            ->select(
                'bus_routes.BusRouteID',
                'bus_routes.RouteSequence',
                'routes.RouteID',
                'routes.RouteName',
                'routes.Latitude',
                'routes.Longitude'
            )
            ->get()
            ->map(function ($stop) {
                return [
                    'BusRouteID' => $stop->BusRouteID,
                    'RouteSequence' => (int) $stop->RouteSequence,
                    'RouteID' => $stop->RouteID,
                    'RouteName' => $stop->RouteName,
                    'Latitude' => $stop->Latitude !== null ? (float) $stop->Latitude : null,
                    'Longitude' => $stop->Longitude !== null ? (float) $stop->Longitude : null,
                ];
            })
            ->values();

        $driverScheduleId = DriverSchedule::where('UserID', $user->UserID)
            ->where('ScheduleID', $schedule->ScheduleID)
            ->value('DriverScheduleID');

        $tripsToday = BusOperation::where('UserID', $user->UserID)
            ->where('ScheduleID', $schedule->ScheduleID)
            ->where('OperationStatus', 'Completed')
            ->whereDate('StartTime', $now->toDateString())
            ->count();

        $running = BusOperation::with(['bus', 'driver'])
            ->where('ScheduleID', $schedule->ScheduleID)
            ->where('OperationStatus', 'Active')
            ->orderBy('StartTime')
            ->get()
            ->map(function ($operation) use ($user) {
                return [
                    'OperationID' => $operation->OperationID,
                    'BusPlateNo' => optional($operation->bus)->BusPlateNo,
                    'DriverName' => optional($operation->driver)->UserName,
                    'CurrentStop' => $operation->Stop,
                    'StartedAt' => $operation->StartTime ? $operation->StartTime->format('H:i') : null,
                    'IsMine' => (int) $operation->UserID === (int) $user->UserID,
                ];
            })
            ->values();

        $data = $this->formatSchedule(
            $schedule,
            $driverScheduleId,
            $stops->count(),
            $tripsToday,
            $running->count(),
            $now->format('l')
        );

        $data = array_merge($data, $this->timeStatus($schedule, $now));
        $data['Stops'] = $stops;
        $data['RunningBuses'] = $running;

        return response()->json([
            'success' => true,
            'message' => 'Driver schedule retrieved successfully.',
            'data' => $data,
        ], 200);
    }

    // ============================================================
    // HELPERS
    // ============================================================

    /**
     * Only bus drivers may use the driver endpoints.
     */
    private function denyIfNotDriver(Request $request)
    {
        if ($request->user()->UserRole !== 'bus_driver') {
            return response()->json([
                'success' => false,
                'message' => 'Only bus drivers can access this resource.',
            ], 403);
        }

        return null;
    }

    // ScheduleID => number of stops.
    private function stopCounts(array $scheduleIds)
    {
        return DB::table('bus_routes')
            ->select('ScheduleID', DB::raw('COUNT(*) as total'))
            ->whereIn('ScheduleID', $scheduleIds)
            ->groupBy('ScheduleID')
            ->pluck('total', 'ScheduleID');
    }

    // ScheduleID => buses running it now (any driver).
    private function runningCounts(array $scheduleIds)
    {
        return DB::table('bus_operations')
            ->select('ScheduleID', DB::raw('COUNT(*) as total'))
            ->whereIn('ScheduleID', $scheduleIds)
            ->where('OperationStatus', 'Active')
            ->groupBy('ScheduleID')
            ->pluck('total', 'ScheduleID');
    }

    // ScheduleID => trips this driver completed today (by StartTime date).
    private function myCompletedToday($userId, array $scheduleIds)
    {
        return DB::table('bus_operations')
            ->select('ScheduleID', DB::raw('COUNT(*) as total'))
            ->where('UserID', $userId)
            ->whereIn('ScheduleID', $scheduleIds)
            ->where('OperationStatus', 'Completed')
            ->whereDate('StartTime', now()->toDateString())
            ->groupBy('ScheduleID')
            ->pluck('total', 'ScheduleID');
    }

    /**
     * Upcoming (before start) / Due (between start and end) / Ended (after end).
     * Warning only: the app asks the driver to confirm, the API does not block.
     */
    private function timeStatus($schedule, Carbon $now): array
    {
        $date = $now->toDateString();
        $start = Carbon::parse($date . ' ' . $this->clock($schedule->StartTime));
        $end = Carbon::parse($date . ' ' . $this->clock($schedule->EndTime));

        if ($now->lt($start)) {
            return [
                'TimeStatus' => 'Upcoming',
                'TimeNote' => 'This trip starts at ' . $start->format('g:i A') . '.',
                'MinutesToStart' => $now->diffInMinutes($start),
            ];
        }

        if ($now->lte($end)) {
            return [
                'TimeStatus' => 'Due',
                'TimeNote' => null,
                'MinutesToStart' => 0,
            ];
        }

        return [
            'TimeStatus' => 'Ended',
            'TimeNote' => 'This trip was due to end at ' . $end->format('g:i A') . '.',
            'MinutesToStart' => 0,
        ];
    }

    /**
     * "HH:MM:SS" from a schedule time, whether the model gives a plain
     * string or a cast date-time.
     */
    private function clock($value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('H:i:s');
        }

        $value = trim((string) $value);

        return str_contains($value, ' ')
            ? substr($value, strrpos($value, ' ') + 1)
            : $value;
    }

    /**
     * One schedule in the shape the Flutter app expects.
     * DriverScheduleID is null when the driver is not assigned (covering).
     * BusCode carries the plate (temporary alias, removed in step 3/4).
     */
    private function formatSchedule($schedule, $driverScheduleId, int $stopCount, int $tripsToday, int $runningCount, string $today): array
    {
        $bus = $schedule->bus;
        $dayOrder = array_search(strtolower(trim((string) $schedule->Day)), self::DAYS);

        return [
            'DriverScheduleID' => $driverScheduleId,
            'IsAssigned' => $driverScheduleId !== null,
            'ScheduleID' => $schedule->ScheduleID,
            'ScheduleCode' => 'R' . str_pad($schedule->ScheduleID, 2, '0', STR_PAD_LEFT),
            'ScheduleName' => $schedule->ScheduleName,
            'Day' => $schedule->Day,
            'DayOrder' => $dayOrder === false ? 99 : $dayOrder,
            'IsToday' => strcasecmp(trim((string) $schedule->Day), $today) === 0,
            'StartTime' => $this->clock($schedule->StartTime),
            'EndTime' => $this->clock($schedule->EndTime),
            'Status' => $schedule->Status,
            'StopCount' => $stopCount,
            'HasEnoughStops' => $stopCount >= self::MIN_STOPS,
            'TripsCompletedToday' => $tripsToday,
            'RunningCount' => $runningCount,
            'Bus' => $bus ? [
                'BusID' => $bus->BusID,
                'BusCode' => $bus->BusPlateNo,
                'BusPlateNo' => $bus->BusPlateNo,
                'BusCampusLocation' => $bus->BusCampusLocation,
                'Capacity' => $bus->Capacity,
                'BusStatus' => $bus->BusStatus,
                'BusNote' => $bus->BusNote,
            ] : null,
        ];
    }
}