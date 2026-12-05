<?php

namespace App\Http\Controllers;

use App\Models\BusRoute;
use App\Models\BusSchedule;
use App\Models\Route;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class BusRouteController extends Controller
{
    public const FILTERS = ['all', 'with', 'nostops'];


    /**
     * ==========================================================
     * MANAGE BUS ROUTE PAGE (Schedule Routes tab + Stops tab)
     * ==========================================================
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $day = $request->query('day');
        $filter = $request->query('filter', 'all');
        $days = BusScheduleController::DAYS;

        if (! in_array($day, $days, true)) {
            $day = null;
        }

        if (! in_array($filter, self::FILTERS, true)) {
            $filter = 'all';
        }

        // All stop rows of every schedule, in order
        $stopRows = DB::table('bus_routes')
            ->join('routes', 'routes.RouteID', '=', 'bus_routes.RouteID')
            ->orderBy('bus_routes.ScheduleID')
            ->orderBy('bus_routes.RouteSequence')
            ->orderBy('bus_routes.BusRouteID')
            ->get([
                'bus_routes.BusRouteID',
                'bus_routes.ScheduleID',
                'bus_routes.RouteID',
                'routes.RouteName',
            ])
            ->groupBy('ScheduleID');

        // bus_routes rows that trips have used (these stops are locked)
        $usedRows = array_flip(
            DB::table('bus_operations')
                ->whereNotNull('BusRouteID')
                ->distinct()
                ->pluck('BusRouteID')
                ->map(fn ($id) => (int) $id)
                ->all()
        );

        $runningIds = array_flip(
            DB::table('bus_operations')
                ->where('OperationStatus', 'Active')
                ->distinct()
                ->pluck('ScheduleID')
                ->map(fn ($id) => (int) $id)
                ->all()
        );

        $historyIds = array_flip(
            DB::table('bus_operations')
                ->distinct()
                ->pluck('ScheduleID')
                ->map(fn ($id) => (int) $id)
                ->all()
        );

        // Every schedule (used by the route builder, copy-from and apply-to-many)
        $allSchedules = $this->orderByDay(BusSchedule::query())->get();

        $scheduleData = $allSchedules->mapWithKeys(function ($schedule) use ($stopRows, $usedRows, $runningIds, $historyIds) {
            $rows = $stopRows->get($schedule->ScheduleID, collect());

            return [
                $schedule->ScheduleID => [
                    'id' => $schedule->ScheduleID,
                    'label' => $this->label($schedule),
                    'day' => $schedule->Day,
                    'start' => $schedule->StartTime?->format('H:i'),
                    'status' => $schedule->Status,
                    'running' => isset($runningIds[$schedule->ScheduleID]),
                    'hasHistory' => isset($historyIds[$schedule->ScheduleID]),
                    'stops' => $rows->map(fn ($row) => [
                        'routeId' => (int) $row->RouteID,
                        'name' => $row->RouteName,
                        'locked' => isset($usedRows[(int) $row->BusRouteID]),
                    ])->values(),
                ],
            ];
        });

        // Paginated schedule table
        $query = BusSchedule::query()->withCount('busRoutes as stops_count');

        if ($search !== '') {
            $query->whereHas('busRoutes.route', function ($q) use ($search) {
                $q->where('RouteName', 'like', '%' . $search . '%');
            });
        }

        if ($day) {
            $query->where('Day', $day);
        }

        if ($filter === 'with') {
            $query->has('busRoutes', '>=', 2);
        } elseif ($filter === 'nostops') {
            $query->has('busRoutes', '<', 2);
        }

        $schedules = $this->orderByDay($query)
            ->paginate(20)
            ->withQueryString();

        // Stops tab
        $stops = Route::orderBy('RouteName')->get();

        $usage = [];

        foreach ($stopRows as $scheduleId => $rows) {
            foreach ($rows->pluck('RouteID')->unique() as $routeId) {
                $usage[(int) $routeId][] = $scheduleData[$scheduleId]['label'] ?? 'Schedule #' . $scheduleId;
            }
        }

        $stopData = $stops->mapWithKeys(fn ($stop) => [
            $stop->RouteID => [
                'id' => $stop->RouteID,
                'name' => $stop->RouteName,
                'lat' => (float) $stop->Latitude,
                'lng' => (float) $stop->Longitude,
                'usedBy' => $usage[$stop->RouteID] ?? [],
                'updateUrl' => route('bus-routes.routes.update', $stop->RouteID),
                'deleteUrl' => route('bus-routes.routes.destroy', $stop->RouteID),
            ],
        ]);

        $withRoute = $scheduleData->filter(fn ($s) => count($s['stops']) >= 2)->count();

        $summary = [
            'all' => $allSchedules->count(),
            'with' => $withRoute,
            'nostops' => $allSchedules->count() - $withRoute,
            'stops' => $stops->count(),
        ];

        $stopOld = $this->stopOldInput($request);

        $tab = ($request->query('tab') === 'stops' || $stopOld) ? 'stops' : 'schedules';

        return view('admin.bus-routes.index', [
            'tab' => $tab,
            'schedules' => $schedules,
            'scheduleData' => $scheduleData,
            'scheduleOrder' => $allSchedules->pluck('ScheduleID')->values(),
            'stops' => $stops,
            'stopData' => $stopData,
            'summary' => $summary,
            'search' => $search,
            'day' => $day,
            'filter' => $filter,
            'days' => $days,
            'today' => now()->format('l'),
            'stopOld' => $stopOld,
            'openEdit' => (int) $request->query('edit', 0) ?: null,
        ]);
    }


    /**
     * ==========================================================
     * SEARCH LOCATION USING NOMINATIM / OPENSTREETMAP
     * ==========================================================
     */
    public function searchLocation(Request $request)
    {
        $request->validate([
            'query' => ['required', 'string', 'max:255'],
        ]);

        $query = trim($request->query('query'));

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'StudyRideV2/1.0 (UMPSA Final Year Project)',
                'Accept' => 'application/json',
            ])
            ->timeout(10)
            ->get('https://nominatim.openstreetmap.org/search', [
                'q' => $query,
                'format' => 'jsonv2',
                'limit' => 5,
                'countrycodes' => 'my',
                'addressdetails' => 1,
            ]);

            if (! $response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to search the location at this time.',
                ], 500);
            }

            $results = collect($response->json())
                ->map(fn ($result) => [
                    'display_name' => $result['display_name'] ?? 'Unknown location',
                    'latitude' => $result['lat'] ?? null,
                    'longitude' => $result['lon'] ?? null,
                ])
                ->filter(fn ($result) => ! empty($result['latitude']) && ! empty($result['longitude']))
                ->values();

            return response()->json([
                'success' => true,
                'results' => $results,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to connect to the location search service.',
            ], 500);
        }
    }


    /**
     * ==========================================================
     * STOPS: CREATE / UPDATE / DELETE
     * ==========================================================
     */
    public function storeRoute(Request $request)
    {
        $validated = $request->validateWithBag('addStop', $this->stopRules(), [], $this->stopAttributes());

        $name = $this->cleanName($validated['RouteName']);

        if ($this->nameTaken($name)) {
            throw ValidationException::withMessages([
                'RouteName' => 'A stop named "' . $name . '" already exists.',
            ])->errorBag('addStop');
        }

        Route::create([
            'RouteName' => $name,
            'Latitude' => $validated['Latitude'],
            'Longitude' => $validated['Longitude'],
        ]);

        return redirect()
            ->route('bus-routes.index', ['tab' => 'stops'])
            ->with('success', 'Stop "' . $name . '" added successfully.');
    }


    public function updateRoute(Request $request, $id)
    {
        $route = Route::findOrFail($id);

        $validated = $request->validateWithBag('editStop', $this->stopRules(), [], $this->stopAttributes());

        $name = $this->cleanName($validated['RouteName']);

        if ($this->nameTaken($name, $route->RouteID)) {
            throw ValidationException::withMessages([
                'RouteName' => 'A stop named "' . $name . '" already exists.',
            ])->errorBag('editStop');
        }

        $route->update([
            'RouteName' => $name,
            'Latitude' => $validated['Latitude'],
            'Longitude' => $validated['Longitude'],
        ]);

        return redirect()
            ->route('bus-routes.index', ['tab' => 'stops'])
            ->with('success', 'Stop "' . $name . '" updated successfully.');
    }


    /**
     * Blocked while any schedule uses the stop
     * (deleting would cascade to bus_routes and their trips).
     */
    public function destroyRoute($id)
    {
        $route = Route::findOrFail($id);

        $scheduleIds = BusRoute::where('RouteID', $route->RouteID)
            ->distinct()
            ->pluck('ScheduleID');

        if ($scheduleIds->isNotEmpty()) {
            $labels = $this->orderByDay(BusSchedule::whereIn('ScheduleID', $scheduleIds))
                ->limit(5)
                ->get()
                ->map(fn ($s) => $this->label($s));

            $more = $scheduleIds->count() - $labels->count();

            return redirect()
                ->route('bus-routes.index', ['tab' => 'stops'])
                ->with('error', 'Stop "' . $route->RouteName . '" is used by ' . $scheduleIds->count()
                    . ' schedule(s): ' . $labels->implode(', ') . ($more > 0 ? ' and ' . $more . ' more' : '')
                    . '. Remove it from those routes first.');
        }

        $name = $route->RouteName;

        $route->delete();

        return redirect()
            ->route('bus-routes.index', ['tab' => 'stops'])
            ->with('success', 'Stop "' . $name . '" deleted successfully.');
    }


    /**
     * ==========================================================
     * SCHEDULE ROUTE: SAVE ORDERED STOPS
     * ==========================================================
     */
    public function saveStops(Request $request, $id)
    {
        $schedule = BusSchedule::findOrFail($id);

        $validated = $request->validate([
            'stops' => ['required', 'array', 'min:2', 'max:50'],
            'stops.*' => ['required', 'integer', 'exists:routes,RouteID'],
        ], [
            'stops.required' => 'A route needs at least 2 stops.',
            'stops.min' => 'A route needs at least 2 stops.',
            'stops.max' => 'A route can have at most 50 stops.',
            'stops.*.exists' => 'One of the selected stops no longer exists.',
        ]);

        $routeIds = array_map('intval', array_values($validated['stops']));

        $oldIds = $this->routeIdsOf($schedule->ScheduleID);

        $error = $this->checkOrder($routeIds) ?? $this->syncStops($schedule, $routeIds);

        if ($error) {
            return redirect()
                ->back()
                ->with('error', 'Route for ' . $this->label($schedule) . ' was not saved. ' . $error);
        }

        $message = 'Route for ' . $this->label($schedule) . ' saved with ' . count($routeIds) . ' stops.';

        if ($this->routeChanged($schedule, $oldIds, $routeIds) && $this->announceRouteChange([$schedule], $routeIds)) {
            $message .= ' A "route changed" announcement was posted to all users.';
        }

        return redirect()
            ->back()
            ->with('success', $message);
    }


    /**
     * ==========================================================
     * APPLY ONE SCHEDULE'S ROUTE TO MANY SCHEDULES
     * ==========================================================
     */
    public function applyRoute(Request $request)
    {
        $validated = $request->validate([
            'source_id' => ['required', 'integer', 'exists:bus_schedules,ScheduleID'],
            'targets' => ['required', 'array', 'min:1'],
            'targets.*' => ['integer', 'distinct', 'exists:bus_schedules,ScheduleID'],
        ], [
            'targets.required' => 'Tick at least one schedule.',
            'targets.min' => 'Tick at least one schedule.',
        ]);

        $source = BusSchedule::findOrFail($validated['source_id']);

        $routeIds = $this->routeIdsOf($source->ScheduleID);

        if (count($routeIds) < 2) {
            return redirect()
                ->back()
                ->with('error', 'The route of ' . $this->label($source) . ' has fewer than 2 stops, so it cannot be applied.');
        }

        $applied = 0;
        $failed = [];
        $changed = [];

        $targets = $this->orderByDay(
            BusSchedule::whereIn('ScheduleID', $validated['targets'])
                ->where('ScheduleID', '!=', $source->ScheduleID)
        )->get();

        foreach ($targets as $target) {
            $oldIds = $this->routeIdsOf($target->ScheduleID);

            $error = $this->syncStops($target, $routeIds);

            if ($error) {
                $failed[] = $this->label($target) . ' (' . $error . ')';
                continue;
            }

            $applied++;

            if ($this->routeChanged($target, $oldIds, $routeIds)) {
                $changed[] = $target;
            }
        }

        $message = 'Route of ' . $this->label($source) . ' applied to ' . $applied . ' schedule(s).';

        if ($changed && $this->announceRouteChange($changed, $routeIds)) {
            $message .= ' One "route changed" announcement was posted for ' . count($changed) . ' active trip(s).';
        }

        $redirect = redirect()
            ->back()
            ->with('success', $message);

        if ($failed) {
            $shown = array_slice($failed, 0, 5);
            $more = count($failed) - count($shown);

            $redirect->with('warning', 'Skipped ' . count($failed) . ' schedule(s): ' . implode('; ', $shown)
                . ($more > 0 ? '; and ' . $more . ' more' : '') . '.');
        }

        return $redirect;
    }


    /* ==========================================================
       HELPERS
    ========================================================== */

    /**
     * Replace a schedule's stops with $routeIds (in order), safely:
     * - not while a trip is running;
     * - rows used by past trips are kept (same BusRouteID) and only renumbered;
     * - removing a stop used by past trips is blocked.
     * Returns an error message, or null on success.
     */
    protected function syncStops(BusSchedule $schedule, array $routeIds): ?string
    {
        if ($schedule->activeOperations()->exists()) {
            return 'A trip is running on this schedule right now.';
        }

        $rows = BusRoute::where('ScheduleID', $schedule->ScheduleID)
            ->orderBy('RouteSequence')
            ->orderBy('BusRouteID')
            ->get()
            ->keyBy('BusRouteID');

        $used = array_flip(
            DB::table('bus_operations')
                ->whereIn('BusRouteID', $rows->keys())
                ->distinct()
                ->pluck('BusRouteID')
                ->map(fn ($v) => (int) $v)
                ->all()
        );

        $free = $rows->all();
        $assigned = [];

        // 1. Rows used by trips go to a position with the same stop
        foreach ($routeIds as $pos => $routeId) {
            foreach ($free as $rowId => $row) {
                if (isset($used[$rowId]) && (int) $row->RouteID === $routeId) {
                    $assigned[$pos] = $row;
                    unset($free[$rowId]);
                    break;
                }
            }
        }

        $blocked = collect($free)->filter(fn ($row, $rowId) => isset($used[$rowId]));

        if ($blocked->isNotEmpty()) {
            $names = Route::whereIn('RouteID', $blocked->pluck('RouteID'))->pluck('RouteName')->implode(', ');

            return 'Past trips used ' . $names . ', so it cannot be removed. Set the schedule Inactive and create a new one instead.';
        }

        // 2. Unused rows with the same stop
        foreach ($routeIds as $pos => $routeId) {
            if (isset($assigned[$pos])) {
                continue;
            }

            foreach ($free as $rowId => $row) {
                if ((int) $row->RouteID === $routeId) {
                    $assigned[$pos] = $row;
                    unset($free[$rowId]);
                    break;
                }
            }
        }

        // 3. Any other unused row is reused
        foreach ($routeIds as $pos => $routeId) {
            if (! isset($assigned[$pos]) && $free) {
                $rowId = array_key_first($free);
                $assigned[$pos] = $free[$rowId];
                unset($free[$rowId]);
            }
        }

        DB::transaction(function () use ($schedule, $routeIds, $assigned, $free) {
            if ($free) {
                BusRoute::whereIn('BusRouteID', array_keys($free))->delete();
            }

            // Move existing numbers out of the way first (unique ScheduleID + RouteID + RouteSequence)
            BusRoute::where('ScheduleID', $schedule->ScheduleID)
                ->update(['RouteSequence' => DB::raw('RouteSequence + 100000')]);

            foreach ($routeIds as $pos => $routeId) {
                if (isset($assigned[$pos])) {
                    $assigned[$pos]->update([
                        'RouteID' => $routeId,
                        'RouteSequence' => $pos + 1,
                    ]);
                } else {
                    BusRoute::create([
                        'ScheduleID' => $schedule->ScheduleID,
                        'RouteID' => $routeId,
                        'RouteSequence' => $pos + 1,
                    ]);
                }
            }
        });

        return null;
    }
        /**
     * Current stop RouteIDs of a schedule, in order.
     */
    protected function routeIdsOf(int $scheduleId): array
    {
        return BusRoute::where('ScheduleID', $scheduleId)
            ->orderBy('RouteSequence')
            ->orderBy('BusRouteID')
            ->pluck('RouteID')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /**
     * Only announce real changes on Active schedules that already had a route
     * (a first-time route is setup, not a change).
     */
    protected function routeChanged(BusSchedule $schedule, array $oldIds, array $newIds): bool
    {
        return $schedule->Status === 'Active'
            && count($oldIds) >= 2
            && $oldIds !== $newIds;
    }

    /**
     * One announcement: per schedule when 1, combined when many.
     */
    protected function announceRouteChange(array $schedules, array $routeIds): bool
    {
        if (! $schedules) {
            return false;
        }

        $names = Route::whereIn('RouteID', $routeIds)->pluck('RouteName', 'RouteID');

        $routeText = collect($routeIds)
            ->map(fn ($id) => $names[$id] ?? 'Unknown stop')
            ->implode(' → ');

        if (count($schedules) === 1) {
            $schedule = $schedules[0];
            $label = $this->label($schedule);

            $posted = Announcement::auto('route_changed', [
                'Title'      => "New stops for {$label}",
                'Message'    => "The {$label} shuttle now follows this route: {$routeText}.",
                'Category'   => 'Route Change',
                'Priority'   => 'Normal',
                'Audience'   => 'all',
                'ScheduleID' => $schedule->ScheduleID,
            ]);

            return (bool) $posted;
        }

        $labels = collect($schedules)->map(fn ($s) => $this->label($s));
        $shown = $labels->take(6)->implode(', ');
        $more = $labels->count() - min(6, $labels->count());

        $posted = Announcement::auto('route_changed', [
            'Title'    => 'New stops for ' . $labels->count() . ' trips',
            'Message'  => "These shuttle trips now follow the route {$routeText}: {$shown}"
                . ($more > 0 ? " and {$more} more" : '') . '.',
            'Category' => 'Route Change',
            'Priority' => 'Normal',
            'Audience' => 'all',
        ]);

        return (bool) $posted;
    }

    protected function checkOrder(array $routeIds): ?string
    {
        for ($i = 1; $i < count($routeIds); $i++) {
            if ($routeIds[$i] === $routeIds[$i - 1]) {
                return 'The same stop cannot appear twice in a row.';
            }
        }

        return null;
    }

    protected function orderByDay($query)
    {
        $dayOrder = "'" . implode("','", BusScheduleController::DAYS) . "'";

        return $query
            ->orderByRaw("FIELD(Day, {$dayOrder})")
            ->orderBy('StartTime')
            ->orderBy('EndTime');
    }

    protected function label(BusSchedule $schedule): string
    {
        return $schedule->Day . ' '
            . ($schedule->StartTime?->format('H:i') ?? '--:--') . '-'
            . ($schedule->EndTime?->format('H:i') ?? '--:--');
    }

    protected function stopRules(): array
    {
        return [
            'RouteName' => ['required', 'string', 'max:255'],
            'Latitude' => ['required', 'numeric', 'between:-90,90'],
            'Longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    protected function stopAttributes(): array
    {
        return [
            'RouteName' => 'stop name',
            'Latitude' => 'latitude',
            'Longitude' => 'longitude',
        ];
    }

    protected function cleanName(string $name): string
    {
        return preg_replace('/\s+/', ' ', trim($name));
    }

    /**
     * Names are unique ignoring letter case and spaces ("Masjid UMPSA" = "MASJIDUMPSA").
     */
    protected function nameTaken(string $name, ?int $ignoreId = null): bool
    {
        $key = strtoupper(str_replace(' ', '', $name));

        return Route::whereRaw("UPPER(REPLACE(RouteName, ' ', '')) = ?", [$key])
            ->when($ignoreId, fn ($q) => $q->where('RouteID', '!=', $ignoreId))
            ->exists();
    }

    /**
     * Old input for reopening the stop modal after a validation error.
     */
    protected function stopOldInput(Request $request): ?array
    {
        $errors = session('errors');

        if (! $errors) {
            return null;
        }

        foreach (['addStop' => 'add', 'editStop' => 'edit'] as $bag => $mode) {
            if ($errors->hasBag($bag) && $errors->getBag($bag)->any()) {
                $id = $request->old('edit_stop_id');

                return [
                    'mode' => $mode,
                    'id' => $id ? (int) $id : null,
                    'action' => ($mode === 'edit' && $id)
                        ? route('bus-routes.routes.update', $id)
                        : route('bus-routes.routes.store'),
                    'name' => $request->old('RouteName'),
                    'lat' => $request->old('Latitude'),
                    'lng' => $request->old('Longitude'),
                ];
            }
        }

        return null;
    }
}