<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusCheckIn;
use App\Models\BusOperation;
use App\Services\RoadPathService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LiveTrackingController extends Controller
{
    /**
     * GET /api/live-buses
     * All running trips (OperationStatus = Active) for the student Live Tracking screen.
     *
     * Plan vs actual: the bus and driver come from the trip itself
     * (bus_operations.BusID / UserID), not from the schedule's planned bus
     * or assigned driver. Several buses can run the same schedule.
     */
    public function index(Request $request, RoadPathService $roads): JsonResponse
    {
        // No driver: students never see who is driving (privacy).
        $operations = BusOperation::with(['schedule', 'bus'])
            ->withCount(['busCheckIns as passengers_count' => function ($query) {
                $query->where('CheckInStatus', 'Checked In');
            }])
            ->where('OperationStatus', 'Active')
            ->orderBy('OperationID')
            ->get();

        // This student's current check-ins on the running trips.
        $myCheckIns = BusCheckIn::where('UserID', $request->user()->UserID)
            ->where('CheckInStatus', 'Checked In')
            ->whereIn('OperationID', $operations->pluck('OperationID'))
            ->get()
            ->keyBy('OperationID');

        // ?lite=1: skip the road path (used by the stop alert every 15 s).
        $lite = $request->boolean('lite');

        $data = $operations->map(function ($operation) use ($myCheckIns, $roads, $lite) {
            $schedule = $operation->schedule;
            $bus = $operation->bus;

            $stops = DB::table('bus_routes')
                ->join('routes', 'routes.RouteID', '=', 'bus_routes.RouteID')
                ->where('bus_routes.ScheduleID', $operation->ScheduleID)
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

            $currentIndex = $stops->search(function ($stop) use ($operation) {
                return $stop->BusRouteID == $operation->BusRouteID;
            });

            if ($currentIndex === false) {
                $currentIndex = 0;
            }

            $capacity = (int) optional($bus)->Capacity;
            $passengers = (int) $operation->passengers_count;

            $secondsAgo = $operation->Time ? $operation->Time->diffInSeconds(now()) : null;
            $hasLocation = $operation->Latitude !== null && $operation->Longitude !== null;

            $myCheckIn = $myCheckIns->get($operation->OperationID);

            return [
                'OperationID' => $operation->OperationID,
                'ScheduleID' => $operation->ScheduleID,
                
                'ScheduleName' => optional($schedule)->ScheduleName,
                'BusID' => $operation->BusID,
                
                'BusPlateNo' => optional($bus)->BusPlateNo,
                'Capacity' => $capacity,
                'Passengers' => $passengers,
                'SeatsAvailable' => max($capacity - $passengers, 0),
                
                'Latitude' => $operation->Latitude,
                'Longitude' => $operation->Longitude,
                'Heading' => $operation->Heading,
                'SecondsSinceUpdate' => $secondsAgo,
                'IsLive' => $hasLocation && $secondsAgo !== null && $secondsAgo <= 60,
                'CurrentStop' => $operation->Stop,
                'CurrentIndex' => $currentIndex,
                'Stops' => $stops,
                // Road-following line through the stops ([[lat, lng], ...]),
                // or [] -> the app draws straight lines between stops.
                // ?lite=1 (student stop alert): no road path, much smaller.
                'Path' => $lite ? [] : $roads->pathFor($stops),
                'IsCheckedIn' => $myCheckIn !== null,
                'MyCheckInID' => optional($myCheckIn)->CheckInID,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Live buses retrieved successfully.',
            // Check-in radius in metres, or null (demo: no location needed).
            'CheckInRadius' => BusCheckInController::checkInRadius(),
            'data' => $data,
        ]);
    }
}