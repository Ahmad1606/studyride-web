<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BusCheckIn;
use App\Models\BusOperation;
use App\Models\BusSchedule;
use App\Models\DriverSchedule;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DriverOperationController extends Controller
{
    // Same rule as admin "Needs Stops" (< 2).
    private const MIN_STOPS = 2;

    // Started within this many minutes of the schedule = on time.
    private const ON_TIME_MARGIN = 5;

    /**
     * GET /api/driver/operations/current
     *
     * The driver's trip in progress (if any) and the last trip
     * they completed today (if any). Ownership = bus_operations.UserID.
     */
    public function current(Request $request)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $userId = $request->user()->UserID;

        $active = $this->driverOperations($userId)
            ->where('OperationStatus', 'Active')
            ->orderByDesc('StartTime')
            ->first();

        $lastCompleted = $this->driverOperations($userId)
            ->where('OperationStatus', 'Completed')
            ->whereDate('EndTime', now()->toDateString())
            ->orderByDesc('EndTime')
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Current operation retrieved successfully.',
            'data' => [
                'Active' => $active ? $this->formatOperation($active) : null,
                'LastCompleted' => $lastCompleted ? $this->formatOperation($lastCompleted) : null,
            ],
        ], 200);
    }

    /**
     * GET /api/driver/buses/available?ScheduleID=5
     *
     * Buses the driver can pick at Start Trip: In Service and not on an
     * Active trip. The schedule's planned bus comes first (IsPlanned).
     * PlannedBus says why the planned bus can't be used, if so.
     */
    public function availableBuses(Request $request)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $validated = $request->validate([
            'ScheduleID' => ['nullable', 'integer'],
        ]);

        $schedule = !empty($validated['ScheduleID'])
            ? BusSchedule::with('bus')->find($validated['ScheduleID'])
            : null;

        $plannedId = $schedule ? $schedule->BusID : null;

        // BusID => its running trip.
        $activeTrips = BusOperation::with('driver')
            ->where('OperationStatus', 'Active')
            ->whereNotNull('BusID')
            ->get()
            ->keyBy('BusID');

        $buses = Bus::where('BusStatus', 'Active')
            ->whereNotIn('BusID', $activeTrips->keys()->all())
            ->orderBy('BusPlateNo')
            ->get()
            ->map(function ($bus) use ($plannedId) {
                return [
                    'BusID' => $bus->BusID,
                    'BusPlateNo' => $bus->BusPlateNo,
                    'BusCampusLocation' => $bus->BusCampusLocation,
                    'Capacity' => (int) $bus->Capacity,
                    'IsPlanned' => $plannedId !== null && (int) $bus->BusID === (int) $plannedId,
                ];
            });

        [$planned, $others] = $buses->partition(function ($bus) {
            return $bus['IsPlanned'];
        });

        $buses = $planned->concat($others)->values();

        $plannedBus = null;

        if ($schedule && $schedule->bus) {
            $bus = $schedule->bus;
            $trip = $activeTrips->get($bus->BusID);

            if (strcasecmp((string) $bus->BusStatus, 'Active') !== 0) {
                $available = false;
                $reason = 'Not in Service' . ($bus->BusNote ? ': ' . $bus->BusNote : '') . '.';
            } elseif ($trip) {
                $available = false;
                $reason = 'On another trip'
                    . ($trip->driver ? ' with ' . $trip->driver->UserName : '') . '.';
            } else {
                $available = true;
                $reason = null;
            }

            $plannedBus = [
                'BusID' => $bus->BusID,
                'BusPlateNo' => $bus->BusPlateNo,
                'Available' => $available,
                'Reason' => $reason,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Available buses retrieved successfully.',
            'data' => [
                'ScheduleID' => optional($schedule)->ScheduleID,
                'PlannedBus' => $plannedBus,
                'Buses' => $buses,
                'Count' => $buses->count(),
            ],
        ], 200);
    }

    /**
     * POST /api/driver/operations/start
     * Body: { "ScheduleID": 5, "BusID": 2 }
     * Old app (until step 3): { "DriverScheduleID": 1 } -> planned bus if free.
     *
     * Rules (plan vs actual):
     * - any Active driver can start any Active schedule that runs today
     *   (DriverScheduleID is filled only if the driver is assigned)
     * - the schedule needs at least 2 stops
     * - one active trip per driver, one active trip per bus
     * - several buses may run the same schedule at the same time
     * - the bus must be In Service
     */
    public function start(Request $request)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $validated = $request->validate([
            'ScheduleID' => ['nullable', 'integer', 'required_without:DriverScheduleID'],
            'DriverScheduleID' => ['nullable', 'integer'],
            'BusID' => ['nullable', 'integer'],
            // Phone position at Start Trip (for the start radius).
            'Latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'Longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $user = $request->user();

        $scheduleId = $validated['ScheduleID'] ?? null;

        if (!$scheduleId) {
            $scheduleId = DriverSchedule::where('DriverScheduleID', $validated['DriverScheduleID'])
                ->where('UserID', $user->UserID)
                ->value('ScheduleID');

            if (!$scheduleId) {
                return $this->error('Schedule not found or not assigned to you.', 404);
            }
        }

        $schedule = BusSchedule::with('bus')->find($scheduleId);

        if (!$schedule) {
            return $this->error('Schedule not found.', 404);
        }

        if (strcasecmp(trim((string) $schedule->Status), 'Active') !== 0) {
            return $this->error('This schedule is not active.', 422);
        }

        if (strcasecmp(trim((string) $schedule->Day), now()->format('l')) !== 0) {
            return $this->error(
                'This schedule runs on ' . $schedule->Day . '. You can only start today\'s schedules.',
                422
            );
        }

        $stops = $this->orderedStops($schedule->ScheduleID);

        if ($stops->count() < self::MIN_STOPS) {
            return $this->error(
                'This schedule needs at least 2 stops before a trip can start. Ask the admin to add them.',
                422
            );
        }

        $firstStop = $stops->first();

        $startLat = isset($validated['Latitude']) ? (float) $validated['Latitude'] : null;
        $startLng = isset($validated['Longitude']) ? (float) $validated['Longitude'] : null;

        // Start radius: the driver must be at the depot (or the first stop when
        // no depot is set). Off with START_TRIP_RADIUS_CHECK=false for demos.
        $radiusError = $this->startRadiusError($firstStop, $startLat, $startLng);

        if ($radiusError) {
            return $this->error($radiusError, 422);
        }

        // No bus chosen (old app): use the planned bus.
        $busId = $validated['BusID'] ?? $schedule->BusID;

        if (!$busId) {
            return $this->error('Choose a bus to start this trip.', 422);
        }

        // Filled only when the driver is assigned to this schedule.
        $driverScheduleId = DriverSchedule::where('ScheduleID', $schedule->ScheduleID)
            ->where('UserID', $user->UserID)
            ->value('DriverScheduleID');

        return DB::transaction(function () use ($user, $schedule, $firstStop, $busId, $driverScheduleId, $startLat, $startLng) {
            // Lock the driver row and the bus row so a double tap or two
            // drivers picking the same bus can't create two trips.
            User::where('UserID', $user->UserID)->lockForUpdate()->first();

            $driverBusy = BusOperation::where('OperationStatus', 'Active')
                ->where('UserID', $user->UserID)
                ->exists();

            if ($driverBusy) {
                return $this->error('You already have a trip in progress. Complete it before starting another.', 409);
            }

            $bus = Bus::where('BusID', $busId)->lockForUpdate()->first();

            if (!$bus) {
                return $this->error('Bus not found.', 404);
            }

            if (strcasecmp((string) $bus->BusStatus, 'Active') !== 0) {
                return $this->error(
                    $bus->BusPlateNo . ' is Not in Service'
                        . ($bus->BusNote ? ' (' . $bus->BusNote . ')' : '')
                        . '. Choose another bus.',
                    422
                );
            }

            $busTrip = BusOperation::with('driver')
                ->where('OperationStatus', 'Active')
                ->where('BusID', $bus->BusID)
                ->first();

            if ($busTrip) {
                return $this->error(
                    $bus->BusPlateNo . ' is already on a trip'
                        . ($busTrip->driver ? ' with ' . $busTrip->driver->UserName : '')
                        . '. Choose another bus.',
                    409
                );
            }

            $hasPosition = $startLat !== null && $startLng !== null;

            $operation = BusOperation::create([
                'StartTime' => now(),
                'EndTime' => null,
                // The phone's position at Start Trip is the bus's first position.
                'Time' => $hasPosition ? now() : null,
                'Latitude' => $hasPosition ? $startLat : null,
                'Longitude' => $hasPosition ? $startLng : null,
                'Stop' => $firstStop->RouteName,
                'OperationStatus' => 'Active',
                'ScheduleID' => $schedule->ScheduleID,
                'DriverScheduleID' => $driverScheduleId,
                'UserID' => $user->UserID,
                'BusID' => $bus->BusID,
                'BusRouteID' => $firstStop->BusRouteID,
            ]);

            $operation->load(['schedule', 'bus']);

            return response()->json([
                'success' => true,
                'message' => 'Trip started on ' . $bus->BusPlateNo . '.',
                'data' => $this->formatOperation($operation),
            ], 201);
        });
    }

    /**
     * POST /api/driver/operations/{operationId}/next-stop
     *
     * Moves BusRouteID / Stop to the next stop in RouteSequence order.
     */
    public function nextStop(Request $request, $operationId)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $operation = $this->findActiveOperation($request, $operationId);

        if ($operation instanceof JsonResponse) {
            return $operation;
        }

        $stops = $this->orderedStops($operation->ScheduleID);

        $index = $stops->search(function ($stop) use ($operation) {
            return (int) $stop->BusRouteID === (int) $operation->BusRouteID;
        });

        // If the current stop was removed from the route, continue from the first stop.
        if ($index === false) {
            $index = -1;
        }

        if ($index >= $stops->count() - 1) {
            return $this->error('You are at the final stop. Complete the trip instead.', 422);
        }

        $next = $stops[$index + 1];

        $operation->update([
            'BusRouteID' => $next->BusRouteID,
            'Stop' => $next->RouteName,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Moved to ' . $next->RouteName . '.',
            'data' => $this->formatOperation($operation->fresh(['schedule', 'bus'])),
        ], 200);
    }

    /**
     * POST /api/driver/operations/{operationId}/complete
     */
    public function complete(Request $request, $operationId)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $operation = $this->findActiveOperation($request, $operationId);

        if ($operation instanceof JsonResponse) {
            return $operation;
        }

        // End the trip and check out everyone still on board, together.
        $checkedOut = DB::transaction(function () use ($operation) {
            $operation->update([
                'EndTime' => now(),
                'OperationStatus' => 'Completed',
            ]);

            // Students who never tapped Check Out are off the bus now.
            return BusCheckIn::where('OperationID', $operation->OperationID)
                ->where('CheckInStatus', 'Checked In')
                ->update(['CheckInStatus' => 'Checked Out']);
        });

        return response()->json([
            'success' => true,
            'message' => $checkedOut > 0
                ? 'Trip completed. ' . $checkedOut . ' student(s) still on board were checked out.'
                : 'Trip completed.',
            'data' => $this->formatOperation($operation->fresh(['schedule', 'bus'])),
        ], 200);
    }

    /**
     * POST /api/driver/operations/{operationId}/location
     * Body: { "Latitude": 3.5436, "Longitude": 103.4289, "Heading": 90.5 }
     *
     * Saves the bus's latest GPS position on the active trip.
     * Time = when this update was received.
     */
    public function location(Request $request, $operationId)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $validated = $request->validate([
            'Latitude' => ['required', 'numeric', 'between:-90,90'],
            'Longitude' => ['required', 'numeric', 'between:-180,180'],
            'Heading' => ['nullable', 'numeric', 'between:0,360'],
        ]);

        $operation = $this->findActiveOperation($request, $operationId);

        if ($operation instanceof JsonResponse) {
            return $operation;
        }

        $operation->update([
            'Latitude' => $validated['Latitude'],
            'Longitude' => $validated['Longitude'],
            'Heading' => $validated['Heading'] ?? null,
            'Time' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Location updated.',
            'data' => $this->formatOperation($operation->fresh(['schedule', 'bus'])),
        ], 200);
    }

    /**
     * GET /api/driver/trips
     *
     * The driver's completed trips (newest first, max 20), assigned or
     * covering, and summary numbers for Home and Profile.
     *
     * On time = the trip started within ON_TIME_MARGIN minutes of the
     * schedule's StartTime (early or late).
     */
    public function trips(Request $request)
    {
        $denied = $this->denyIfNotDriver($request);

        if ($denied) {
            return $denied;
        }

        $user = $request->user();
        $today = now()->toDateString();

        // Every completed trip this driver ran (assigned or covering).
        $completed = $this->driverOperations($user->UserID)
            ->where('OperationStatus', 'Completed')
            ->withCount('busCheckIns')
            ->orderByDesc('EndTime')
            ->get();

        $trips = $completed
            ->take(20)
            ->map(function ($operation) {
                $schedule = $operation->schedule;
                $bus = $operation->bus;
                $delay = $this->startDelayMinutes($operation);

                return [
                    'OperationID' => $operation->OperationID,
                    'ScheduleCode' => 'R' . str_pad($operation->ScheduleID, 2, '0', STR_PAD_LEFT),
                    'ScheduleName' => $schedule ? $schedule->ScheduleName : '-',
                    'BusCode' => $bus ? $bus->BusPlateNo : null,
                    'BusPlateNo' => $bus ? $bus->BusPlateNo : null,
                    'IsCovering' => $operation->DriverScheduleID === null,
                    'StartTime' => $operation->StartTime ? $operation->StartTime->format('Y-m-d H:i:s') : null,
                    'EndTime' => $operation->EndTime ? $operation->EndTime->format('Y-m-d H:i:s') : null,
                    'PlannedStart' => $schedule ? $this->clockLabel($schedule->StartTime) : null,
                    'StartDelayMinutes' => $delay,
                    'OnTime' => $delay === null ? null : abs($delay) <= self::ON_TIME_MARGIN,
                    // Everyone who boarded this trip (any check-in status).
                    'Passengers' => $operation->bus_check_ins_count,
                    'Status' => $operation->OperationStatus,
                ];
            })
            ->values();

        $completedIds = $completed->pluck('OperationID');

        $allIds = $this->driverOperations($user->UserID)->pluck('OperationID');

        // Counted by StartTime date, same as admin Trip Reports and Dashboard.
        $todayTrips = $completed->filter(function ($operation) use ($today) {
            return $operation->StartTime
                && $operation->StartTime->toDateString() === $today;
        });

        [$onTimeToday, $onTimeRateToday] = $this->onTimeStats($todayTrips);
        [, $onTimeRate] = $this->onTimeStats($completed);

        // Time actually spent on completed trips (EndTime - StartTime).
        $minutesDriven = $completed->sum(function ($operation) {
            return $operation->StartTime && $operation->EndTime
                ? $operation->StartTime->diffInMinutes($operation->EndTime)
                : 0;
        });

        $totalPassengers = DB::table('bus_check_ins')
            ->whereIn('OperationID', $completedIds)
            ->count();

        // Student ratings on this driver's trips (report_feedback.Rating).
        $ratings = DB::table('report_feedback')
            ->whereIn('BusOperationID', $allIds)
            ->whereNotNull('Rating');

        $ratingCount = (clone $ratings)->count();
        $averageRating = $ratingCount > 0 ? round((float) $ratings->avg('Rating'), 1) : null;

        return response()->json([
            'success' => true,
            'message' => 'Trip history retrieved successfully.',
            'data' => [
                'Trips' => $trips,
                'Summary' => [
                    'TotalTrips' => $completed->count(),
                    'TripsToday' => $todayTrips->count(),
                    'TotalPassengers' => $totalPassengers,
                    'AverageRating' => $averageRating,
                    'RatingCount' => $ratingCount,
                    'MemberSince' => $user->created_at ? $user->created_at->format('Y') : null,
                    'OnTimeToday' => $onTimeToday,
                    'OnTimeRateToday' => $onTimeRateToday,
                    'OnTimeRate' => $onTimeRate,
                    'HoursDriven' => round($minutesDriven / 60, 1),
                ],
            ],
        ], 200);
    }

    // ============================================================
    // HELPERS
    // ============================================================

    /**
     * Minutes the trip started after (+) or before (-) the schedule's
     * StartTime. Null when either time is missing.
     */
    private function startDelayMinutes(BusOperation $operation): ?int
    {
        $planned = $operation->schedule
            ? $this->minutesOfDay($operation->schedule->StartTime)
            : null;

        $started = $this->minutesOfDay($operation->StartTime);

        if ($planned === null || $started === null) {
            return null;
        }

        return $started - $planned;
    }

    /**
     * [number on time, on-time rate in %] for some trips.
     * The rate is null when none of them can be compared.
     */
    private function onTimeStats($operations): array
    {
        $delays = $operations
            ->map(fn ($operation) => $this->startDelayMinutes($operation))
            ->filter(fn ($delay) => $delay !== null);

        if ($delays->isEmpty()) {
            return [0, null];
        }

        $onTime = $delays
            ->filter(fn ($delay) => abs($delay) <= self::ON_TIME_MARGIN)
            ->count();

        return [$onTime, (int) round($onTime / $delays->count() * 100)];
    }

    /**
     * Minutes since midnight from a date-time or an "HH:MM(:SS)" string.
     */
    private function minutesOfDay($value): ?int
    {
        if ($value instanceof \DateTimeInterface) {
            return (int) $value->format('H') * 60 + (int) $value->format('i');
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (str_contains($value, ' ')) {
            $value = substr($value, strrpos($value, ' ') + 1);
        }

        $parts = explode(':', $value);

        if (count($parts) < 2) {
            return null;
        }

        return (int) $parts[0] * 60 + (int) $parts[1];
    }

    /**
     * "07:30" from a schedule time.
     */
    private function clockLabel($value): ?string
    {
        $minutes = $this->minutesOfDay($value);

        if ($minutes === null) {
            return null;
        }

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Start radius settings (config/app.php -> .env).
     * Enabled = false lets drivers start anywhere (demo mode).
     * Depot = where every trip starts (null when DEPOT_LAT/DEPOT_LNG are not set).
     */
    public static function startRadius(): array
    {
        $lat = config('app.depot_lat');
        $lng = config('app.depot_lng');

        return [
            'Enabled' => (bool) config('app.start_trip_radius_check', true),
            'Meters' => (int) config('app.start_trip_radius', 200),
            'Depot' => (is_numeric($lat) && is_numeric($lng)) ? [
                'Name' => (string) config('app.depot_name', 'Depot'),
                'Latitude' => (float) $lat,
                'Longitude' => (float) $lng,
            ] : null,
        ];
    }

    /**
     * Why the driver can't start here, or null when they can.
     * Checked against the depot; without a depot, against the first stop.
     * No check when the radius is off or the place has no coordinates.
     */
    private function startRadiusError($firstStop, ?float $latitude, ?float $longitude): ?string
    {
        $radius = self::startRadius();

        if (!$radius['Enabled']) {
            return null;
        }

        if ($radius['Depot']) {
            $name = $radius['Depot']['Name'];
            $placeLat = $radius['Depot']['Latitude'];
            $placeLng = $radius['Depot']['Longitude'];
            $place = 'the depot';
        } else {
            if ($firstStop->Latitude === null || $firstStop->Longitude === null) {
                return null;
            }

            $name = $firstStop->RouteName;
            $placeLat = (float) $firstStop->Latitude;
            $placeLng = (float) $firstStop->Longitude;
            $place = 'the first stop';
        }

        if ($latitude === null || $longitude === null) {
            return 'Turn on location (GPS) so we can check you are at '
                . $name . ' before starting the trip.';
        }

        $meters = $this->distanceMeters($latitude, $longitude, $placeLat, $placeLng);

        if ($meters <= $radius['Meters']) {
            return null;
        }

        $away = $meters < 1000
            ? (int) round($meters) . ' m'
            : number_format($meters / 1000, 1) . ' km';

        return 'You are ' . $away . ' from ' . $name
            . '. Move within ' . $radius['Meters'] . ' m of ' . $place . ' to start this trip.';
    }

    /**
     * Straight-line distance in metres (haversine).
     */
    private function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function denyIfNotDriver(Request $request)
    {
        if ($request->user()->UserRole !== 'bus_driver') {
            return $this->error('Only bus drivers can access this resource.', 403);
        }

        return null;
    }

    private function error($message, $status)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }

    /**
     * Trips this driver actually ran (bus_operations.UserID),
     * assigned or covering.
     */
    private function driverOperations($userId)
    {
        return BusOperation::with(['schedule', 'bus'])
            ->where('UserID', $userId);
    }

    /**
     * The driver's own operation, which must still be Active.
     * Returns a JsonResponse when it can't be used.
     */
    private function findActiveOperation(Request $request, $operationId)
    {
        $operation = $this->driverOperations($request->user()->UserID)
            ->where('OperationID', $operationId)
            ->first();

        if (!$operation) {
            return $this->error('Trip not found.', 404);
        }

        if ($operation->OperationStatus !== 'Active') {
            return $this->error('This trip is no longer active.', 422);
        }

        return $operation;
    }

    /**
     * Stops of a schedule in RouteSequence order.
     * BusRouteID breaks ties if two stops share a sequence number.
     */
    private function orderedStops($scheduleId)
    {
        return DB::table('bus_routes')
            ->join('routes', 'routes.RouteID', '=', 'bus_routes.RouteID')
            ->where('bus_routes.ScheduleID', $scheduleId)
            ->orderBy('bus_routes.RouteSequence')
            ->orderBy('bus_routes.BusRouteID')
            ->select(
                'bus_routes.BusRouteID',
                'bus_routes.RouteSequence',
                'routes.RouteName',
                'routes.Latitude',
                'routes.Longitude'
            )
            ->get()
            ->values();
    }

    /**
     * Bus and capacity come from the trip's own bus (plan vs actual).
     * BusCode carries the plate (temporary alias, removed in step 3/4).
     */
    private function formatOperation(BusOperation $operation)
    {
        $stops = $this->orderedStops($operation->ScheduleID);

        $index = $stops->search(function ($stop) use ($operation) {
            return (int) $stop->BusRouteID === (int) $operation->BusRouteID;
        });

        // Passengers = students checked in on this trip (student check-in flow).
        $passengers = DB::table('bus_check_ins')
            ->where('OperationID', $operation->OperationID)
            ->where('CheckInStatus', 'Checked In')
            ->count();

        $schedule = $operation->schedule;
        $bus = $operation->bus;
        $capacity = $bus ? (int) $bus->Capacity : 0;

        return [
            'OperationID' => $operation->OperationID,
            'DriverScheduleID' => $operation->DriverScheduleID,
            'IsCovering' => $operation->DriverScheduleID === null,
            'ScheduleID' => $operation->ScheduleID,
            'ScheduleCode' => 'R' . str_pad($operation->ScheduleID, 2, '0', STR_PAD_LEFT),
            'ScheduleName' => $schedule ? $schedule->ScheduleName : null,
            'BusID' => $operation->BusID,
            'BusCode' => $bus ? $bus->BusPlateNo : null,
            'BusPlateNo' => $bus ? $bus->BusPlateNo : null,
            'OperationStatus' => $operation->OperationStatus,
            'StartTime' => $operation->StartTime ? $operation->StartTime->format('Y-m-d H:i:s') : null,
            'EndTime' => $operation->EndTime ? $operation->EndTime->format('Y-m-d H:i:s') : null,
            'Time' => $operation->Time ? $operation->Time->format('Y-m-d H:i:s') : null,
            'Latitude' => $operation->Latitude !== null ? (float) $operation->Latitude : null,
            'Longitude' => $operation->Longitude !== null ? (float) $operation->Longitude : null,
            'Heading' => $operation->Heading !== null ? (float) $operation->Heading : null,
            'CurrentBusRouteID' => $operation->BusRouteID,
            'CurrentStop' => $operation->Stop,
            'CurrentStopIndex' => $index === false ? -1 : $index,
            'StopCount' => $stops->count(),
            'Passengers' => $passengers,
            'Capacity' => $capacity,
            'SeatsAvailable' => max(0, $capacity - $passengers),

            // Full details of the bus used on this trip (Assigned Bus screen).
            'Bus' => $bus ? [
                'BusID' => $bus->BusID,
                'BusPlateNo' => $bus->BusPlateNo,
                'BusCampusLocation' => $bus->BusCampusLocation,
                'Capacity' => $bus->Capacity,
                'BusStatus' => $bus->BusStatus,
                'BusNote' => $bus->BusNote,
            ] : null,
        ];
    }
}