<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusCheckIn;
use App\Models\BusOperation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusCheckInController extends Controller
{
    /**
     * POST /api/check-ins
     * Student checks in to a running trip.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'OperationID' => ['required', 'integer'],
            // Student's phone position (only needed when the radius check is on).
            'Latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'Longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $user = $request->user();

        if ($user->UserRole !== 'student') {
            return response()->json([
                'success' => false,
                'message' => 'Only students can check in to a bus.',
            ], 403);
        }

        return DB::transaction(function () use ($validated, $user) {
            // Lock the trip row so two students can't take the last seat at once.
            $operation = BusOperation::with('bus')
                ->where('OperationID', $validated['OperationID'])
                ->lockForUpdate()
                ->first();

            if (!$operation || $operation->OperationStatus !== 'Active') {
                return response()->json([
                    'success' => false,
                    'message' => 'This trip is not running anymore.',
                ], 409);
            }

            // Only one bus at a time.
            $otherCheckIn = BusCheckIn::where('UserID', $user->UserID)
                ->where('CheckInStatus', 'Checked In')
                ->where('OperationID', '!=', $operation->OperationID)
                ->whereHas('operation', function ($query) {
                    $query->where('OperationStatus', 'Active');
                })
                ->first();

            if ($otherCheckIn) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are already checked in on another bus. Please check out first.',
                ], 409);
            }

            $existing = BusCheckIn::where('UserID', $user->UserID)
                ->where('OperationID', $operation->OperationID)
                ->first();

            if ($existing && $existing->CheckInStatus === 'Checked In') {
                return response()->json([
                    'success' => true,
                    'message' => 'You are already checked in on this bus.',
                    'data' => [
                        'CheckInID' => $existing->CheckInID,
                        'OperationID' => $existing->OperationID,
                        'CheckInStatus' => $existing->CheckInStatus,
                    ],
                ]);
            }

            // Must be near the bus (CHECKIN_RADIUS_CHECK=false turns this off).
            $radiusError = $this->radiusError(
                $operation,
                isset($validated['Latitude']) ? (float) $validated['Latitude'] : null,
                isset($validated['Longitude']) ? (float) $validated['Longitude'] : null
            );

            if ($radiusError) {
                return response()->json([
                    'success' => false,
                    'message' => $radiusError,
                ], 422);
            }

            // Capacity of the bus actually used on this trip.
            $capacity = (int) optional($operation->bus)->Capacity;

            $passengers = BusCheckIn::where('OperationID', $operation->OperationID)
                ->where('CheckInStatus', 'Checked In')
                ->count();

            if ($capacity > 0 && $passengers >= $capacity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sorry, this bus is full.',
                ], 409);
            }

            if ($existing) {
                // Unique (UserID, OperationID): reuse the row after a check-out.
                $existing->CheckInStatus = 'Checked In';
                $existing->CheckInTime = now();
                $existing->save();
                $checkIn = $existing;
            } else {
                $checkIn = BusCheckIn::create([
                    'CheckInStatus' => 'Checked In',
                    'CheckInTime' => now(),
                    'UserID' => $user->UserID,
                    'OperationID' => $operation->OperationID,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'You are checked in. Enjoy your ride!',
                'data' => [
                    'CheckInID' => $checkIn->CheckInID,
                    'OperationID' => $checkIn->OperationID,
                    'CheckInStatus' => $checkIn->CheckInStatus,
                    'SeatsAvailable' => $capacity > 0 ? max($capacity - $passengers - 1, 0) : null,
                ],
            ], 201);
        });
    }

    /**
     * POST /api/check-ins/{checkInId}/check-out
     * Student checks out, which frees the seat.
     */
    public function checkOut(Request $request, $checkInId): JsonResponse
    {
        $checkIn = BusCheckIn::where('CheckInID', $checkInId)
            ->where('UserID', $request->user()->UserID)
            ->first();

        if (!$checkIn) {
            return response()->json([
                'success' => false,
                'message' => 'Check-in not found.',
            ], 404);
        }

        if ($checkIn->CheckInStatus !== 'Checked In') {
            return response()->json([
                'success' => true,
                'message' => 'You have already checked out.',
            ]);
        }

        $checkIn->CheckInStatus = 'Checked Out';
        $checkIn->save();

        return response()->json([
            'success' => true,
            'message' => 'You have checked out. Thanks for riding!',
        ]);
    }

    // ============================================================
    // CHECK-IN RADIUS
    // ============================================================

    /**
     * Check-in radius in metres, or null when the check is off (demo).
     * Also sent to the app in GET /api/live-buses as CheckInRadius.
     */
    public static function checkInRadius(): ?int
    {
        if (!config('app.checkin_radius_check', true)) {
            return null;
        }

        return (int) config('app.checkin_radius', 100);
    }

    /**
     * Error message when the student is too far from the bus, or null.
     * Compares with the bus's GPS when it is fresh (2 min), else with the
     * trip's current stop. Nothing to compare with = allowed.
     */
    private function radiusError(BusOperation $operation, ?float $latitude, ?float $longitude): ?string
    {
        $radius = self::checkInRadius();

        if ($radius === null) {
            return null;
        }

        [$targetLat, $targetLng, $label] = $this->busPoint($operation);

        if ($targetLat === null || $targetLng === null) {
            return null;
        }

        if ($latitude === null || $longitude === null) {
            return 'Turn on location so we can check you are at the bus.';
        }

        $meters = $this->distanceMeters($latitude, $longitude, $targetLat, $targetLng);

        if ($meters <= $radius) {
            return null;
        }

        $away = $meters < 1000
            ? round($meters) . ' m'
            : number_format($meters / 1000, 1) . ' km';

        return 'You are ' . $away . ' from ' . $label
            . '. Move within ' . $radius . ' m of the bus to check in.';
    }

    /**
     * Where the bus is: [lat, lng, label] or [null, null, null].
     */
    private function busPoint(BusOperation $operation): array
    {
        $fresh = $operation->Time && $operation->Time->diffInSeconds(now()) <= 120;

        if ($fresh && $operation->Latitude !== null && $operation->Longitude !== null) {
            return [(float) $operation->Latitude, (float) $operation->Longitude, 'the bus'];
        }

        // GPS too old: use the stop the trip is at.
        $stop = DB::table('bus_routes')
            ->join('routes', 'routes.RouteID', '=', 'bus_routes.RouteID')
            ->where('bus_routes.BusRouteID', $operation->BusRouteID)
            ->select('routes.RouteName', 'routes.Latitude', 'routes.Longitude')
            ->first();

        if ($stop && $stop->Latitude !== null && $stop->Longitude !== null) {
            return [(float) $stop->Latitude, (float) $stop->Longitude, $stop->RouteName];
        }

        return [null, null, null];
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
}