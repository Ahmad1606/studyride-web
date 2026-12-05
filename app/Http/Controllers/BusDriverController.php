<?php

namespace App\Http\Controllers;

use App\Models\BusOperation;
use App\Models\BusSchedule;
use App\Models\DriverSchedule;
use App\Models\User;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class BusDriverController extends Controller
{
    public const FILTERS = ['all', 'active', 'inactive', 'ontrip', 'unassigned'];


    /**
     * ==========================================================
     * MANAGE BUS DRIVER PAGE (everything in modals)
     * ==========================================================
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $filter = $request->query('filter', 'all');
        $today = now()->format('l');

        if (! in_array($filter, self::FILTERS, true)) {
            $filter = 'all';
        }

        $query = $this->drivers()
            ->withCount([
                'driverSchedules as assigned_count',
                'driverSchedules as today_count' => function ($q) use ($today) {
                    $q->whereHas('schedule', fn ($s) => $s->where('Day', $today));
                },
                'drivenOperations as trips_count',
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('UserName', 'like', '%' . $search . '%')
                    ->orWhere('UserEmail', 'like', '%' . $search . '%')
                    ->orWhere('UserContact', 'like', '%' . $search . '%');
            });
        }

        switch ($filter) {
            case 'active':
                $query->where(fn ($q) => $q->where('AccountStatus', 'Active')->orWhereNull('AccountStatus'));
                break;
            case 'inactive':
                $query->where('AccountStatus', 'Inactive');
                break;
            case 'ontrip':
                $query->whereHas('drivenOperations', fn ($q) => $q->where('OperationStatus', 'Active'));
                break;
            case 'unassigned':
                $query->doesntHave('driverSchedules');
                break;
        }

        $drivers = $query->orderBy('UserName')->paginate(20)->withQueryString();

        $pageIds = $drivers->getCollection()->pluck('UserID');

        // Assigned schedule IDs per driver (the plan)
        $assigned = DB::table('driver_schedules')
            ->whereIn('UserID', $pageIds)
            ->get(['UserID', 'ScheduleID'])
            ->groupBy('UserID');

        // Trip running now per driver (the actual)
        $currentTrips = BusOperation::with(['bus', 'schedule'])
            ->where('OperationStatus', 'Active')
            ->whereIn('UserID', $pageIds)
            ->get()
            ->keyBy('UserID');

        // Average student rating per driver (from trips they actually drove)
        $ratings = DB::table('report_feedback')
            ->join('bus_operations', 'bus_operations.OperationID', '=', 'report_feedback.BusOperationID')
            ->whereIn('bus_operations.UserID', $pageIds)
            ->whereNotNull('report_feedback.Rating')
            ->groupBy('bus_operations.UserID')
            ->select(
                'bus_operations.UserID',
                DB::raw('AVG(report_feedback.Rating) as avg_rating'),
                DB::raw('COUNT(*) as rating_count')
            )
            ->get()
            ->keyBy('UserID');

        $driverData = $drivers->getCollection()->mapWithKeys(function ($driver) use ($assigned, $currentTrips, $ratings) {
            $trip = $currentTrips->get($driver->UserID);
            $rating = $ratings->get($driver->UserID);

            return [
                $driver->UserID => [
                    'id' => $driver->UserID,
                    'name' => $driver->UserName,
                    'email' => $driver->UserEmail,
                    'contact' => $driver->UserContact,
                    'status' => $driver->AccountStatus ?? 'Active',
                    'assigned' => $assigned->get($driver->UserID, collect())->pluck('ScheduleID')->map(fn ($v) => (int) $v)->values(),
                    'todayCount' => $driver->today_count,
                    'tripsCount' => $driver->trips_count,
                    'rating' => $rating ? round((float) $rating->avg_rating, 1) : null,
                    'ratingCount' => $rating ? (int) $rating->rating_count : 0,
                    'currentTrip' => $trip ? [
                        'bus' => $trip->bus?->BusPlateNo ?? 'Unknown bus',
                        'schedule' => $trip->schedule ? $this->label($trip->schedule) : '-',
                        'stop' => $trip->Stop ?: '-',
                        'started' => $trip->StartTime?->format('H:i'),
                    ] : null,
                    'deleteUrl' => route('drivers.destroy', $driver->UserID),
                    'assignUrl' => route('drivers.schedule.assign', $driver->UserID),
                    'removeUrl' => route('drivers.schedule.remove', $driver->UserID),
                    'activateUrl' => route('drivers.activate', $driver->UserID),
                    'deactivateUrl' => route('drivers.deactivate', $driver->UserID),
                ],
            ];
        });

        // Every schedule, for the assign modal and the details modal
        $stopRows = DB::table('bus_routes')
            ->join('routes', 'routes.RouteID', '=', 'bus_routes.RouteID')
            ->orderBy('bus_routes.ScheduleID')
            ->orderBy('bus_routes.RouteSequence')
            ->orderBy('bus_routes.BusRouteID')
            ->get(['bus_routes.ScheduleID', 'routes.RouteName'])
            ->groupBy('ScheduleID');

        $allSchedules = $this->orderByDay(BusSchedule::with(['bus', 'driverSchedules.user']))->get();

        $scheduleData = $allSchedules->mapWithKeys(fn ($s) => [
            $s->ScheduleID => [
                'id' => $s->ScheduleID,
                'label' => $this->label($s),
                'day' => $s->Day,
                'start' => $s->StartTime?->format('H:i'),
                'end' => $s->EndTime?->format('H:i'),
                'status' => $s->Status,
                'busPlate' => $s->bus?->BusPlateNo,
                'route' => $stopRows->get($s->ScheduleID, collect())->pluck('RouteName')->values(),
                'drivers' => $s->driverSchedules
                    ->filter(fn ($ds) => $ds->user)
                    ->map(fn ($ds) => ['id' => (int) $ds->UserID, 'name' => $ds->user->UserName])
                    ->values(),
            ],
        ]);

        $summary = [
            'all' => $this->drivers()->count(),
            'active' => $this->drivers()->where(fn ($q) => $q->where('AccountStatus', 'Active')->orWhereNull('AccountStatus'))->count(),
            'inactive' => $this->drivers()->where('AccountStatus', 'Inactive')->count(),
            'ontrip' => $this->drivers()->whereHas('drivenOperations', fn ($q) => $q->where('OperationStatus', 'Active'))->count(),
            'unassigned' => $this->drivers()->doesntHave('driverSchedules')->count(),
        ];

        return view('admin.drivers.index', [
            'drivers' => $drivers,
            'driverData' => $driverData,
            'scheduleData' => $scheduleData,
            'scheduleOrder' => $allSchedules->pluck('ScheduleID')->values(),
            'summary' => $summary,
            'search' => $search,
            'filter' => $filter,
            'today' => $today,
            'openDriver' => session('open_driver'),
        ]);
    }


    /**
     * ==========================================================
     * ADD / EDIT / DELETE DRIVER
     * ==========================================================
     */
    public function store(Request $request)
    {
        $validated = $request->validateWithBag('addDriver', [
            'UserName' => ['required', 'string', 'max:255'],
            'UserEmail' => ['required', 'email', 'max:255', 'unique:users,UserEmail'],
            'UserContact' => ['nullable', 'string', 'max:20'],
            'Password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], $this->attributes());

        $driver = new User();
        $driver->UserName = trim($validated['UserName']);
        $driver->UserEmail = strtolower(trim($validated['UserEmail']));
        $driver->UserContact = $validated['UserContact'] ?? null;
        $driver->Password = Hash::make($validated['Password']);
        $driver->UserRole = 'bus_driver';
        $driver->IsVerify = true;
        $driver->AccountStatus = 'Active';
        $driver->UserMatricNo = null;
        $driver->UserMatricCard = null;
        $driver->save();

        return redirect()
            ->route('drivers.index')
            ->with('success', 'Bus driver ' . $driver->UserName . ' created successfully.');
    }


    
    /**
     * Blocked when the driver has any trip history (deleting would turn
     * their trips into "Unknown driver" and lose their ratings).
     */
    public function destroy($id)
    {
        $driver = $this->drivers()->findOrFail($id);

        $trips = $driver->drivenOperations()->count();

        if ($trips > 0) {
            return redirect()
                ->back()
                ->with('error', $driver->UserName . ' has ' . $trips . ' trip(s) in history and cannot be deleted. Deactivate the account instead.');
        }

        $name = $driver->UserName;

        DB::transaction(function () use ($driver) {
            $driver->tokens()->delete();
            $driver->delete(); // driver_schedules are removed by cascade
        });

        return redirect()
            ->back()
            ->with('success', 'Bus driver ' . $name . ' deleted successfully.');
    }


    /**
     * ==========================================================
     * ACTIVATE / DEACTIVATE (AccountStatus)
     * ==========================================================
     */
    public function activate($id)
    {
        $driver = $this->drivers()->findOrFail($id);

        $driver->AccountStatus = 'Active';
        $driver->save();

        return redirect()
            ->back()
            ->with('success', $driver->UserName . ' is now Active and can sign in to the app.');
    }


    public function deactivate($id)
    {
        $driver = $this->drivers()->findOrFail($id);

        if ($driver->drivenOperations()->where('OperationStatus', 'Active')->exists()) {
            return redirect()
                ->back()
                ->with('error', $driver->UserName . ' is on a trip right now. Deactivate after the trip is completed.');
        }

        $driver->AccountStatus = 'Inactive';
        $driver->save();

        $driver->tokens()->delete();

        $redirect = redirect()
            ->back()
            ->with('success', $driver->UserName . ' is now Inactive and was signed out of the app.');

        $assigned = $driver->driverSchedules()->count();

        if ($assigned > 0) {
            $redirect->with('warning', $driver->UserName . ' is still assigned to ' . $assigned
                . ' schedule(s). Other drivers can cover them, or remove the assignments in the driver details.');
        }

        return $redirect;
    }


    /**
     * ==========================================================
     * ASSIGN MANY SCHEDULES (the plan)
     * Overlapping times on the same day are skipped with a warning.
     * ==========================================================
     */
    public function assignSchedule(Request $request, $id)
    {
        $driver = $this->drivers()->findOrFail($id);

        $validated = $request->validate([
            'ScheduleIDs' => ['required', 'array', 'min:1'],
            'ScheduleIDs.*' => ['integer', 'distinct', 'exists:bus_schedules,ScheduleID'],
        ], [
            'ScheduleIDs.required' => 'Tick at least one schedule.',
            'ScheduleIDs.min' => 'Tick at least one schedule.',
        ]);

        // Schedules the driver already has
        $taken = BusSchedule::whereIn(
            'ScheduleID',
            DriverSchedule::where('UserID', $driver->UserID)->pluck('ScheduleID')
        )->get()->keyBy('ScheduleID');

        $requested = $this->orderByDay(BusSchedule::whereIn('ScheduleID', $validated['ScheduleIDs']))->get();

        $added = 0;
        $already = 0;
        $skipped = [];
        $addedLabels = [];

        DB::transaction(function () use ($driver, $requested, &$taken, &$added, &$already, &$skipped, &$addedLabels) {
            foreach ($requested as $schedule) {
                if ($taken->has($schedule->ScheduleID)) {
                    $already++;
                    continue;
                }

                $clash = $taken->first(fn ($other) => $this->overlaps($schedule, $other));

                if ($clash) {
                    $skipped[] = $this->label($schedule) . ' (overlaps ' . $this->label($clash) . ')';
                    continue;
                }

                DriverSchedule::create([
                    'UserID' => $driver->UserID,
                    'ScheduleID' => $schedule->ScheduleID,
                ]);

                $taken->put($schedule->ScheduleID, $schedule);
                $addedLabels[] = $this->label($schedule);
                $added++;
            }
        });

        $success = 'Assigned ' . $added . ' schedule(s) to ' . $driver->UserName . '.'
            . ($already ? ' ' . $already . ' were already assigned.' : '');

        // Automatic announcement for this driver only (the plan; the bus is confirmed at Start Trip)
        if ($addedLabels) {
            $shown = array_slice($addedLabels, 0, 8);
            $more = count($addedLabels) - count($shown);

            $posted = Announcement::auto('driver_assigned', [
                'Title'        => count($addedLabels) === 1
                    ? 'New schedule: ' . $addedLabels[0]
                    : 'You have ' . count($addedLabels) . ' new schedules',
                'Message'      => 'You have been assigned to: ' . implode(', ', $shown)
                    . ($more > 0 ? ' and ' . $more . ' more' : '')
                    . '. Check the Assignment tab for the route. You confirm the bus when you start the trip.',
                'Category'     => 'Schedule Change',
                'Priority'     => 'Normal',
                'Audience'     => 'bus_driver',
                'TargetUserID' => $driver->UserID,
            ]);

            if ($posted) {
                $success .= ' ' . $driver->UserName . ' will see an announcement in the app.';
            }
        }

        $redirect = redirect()
            ->back()
            ->with('open_driver', $driver->UserID)
            ->with('success', $success);

        if ($skipped) {
            $shown = array_slice($skipped, 0, 5);
            $more = count($skipped) - count($shown);

            $redirect->with('warning', 'Skipped ' . count($skipped) . ' overlapping schedule(s): '
                . implode('; ', $shown) . ($more > 0 ? '; and ' . $more . ' more' : '') . '.');
        }

        if (($driver->AccountStatus ?? 'Active') !== 'Active') {
            $redirect->with('error', $driver->UserName . ' is Inactive and cannot sign in until the account is activated.');
        }

        return $redirect;
    }


    /**
     * Remove one assignment. Trip history is kept
     * (bus_operations.DriverScheduleID is set to null, UserID stays).
     */
    public function removeSchedule(Request $request, $id)
    {
        $driver = $this->drivers()->findOrFail($id);

        $validated = $request->validate([
            'ScheduleID' => ['required', 'integer', 'exists:bus_schedules,ScheduleID'],
        ]);

        $assignment = DriverSchedule::with('schedule')
            ->where('UserID', $driver->UserID)
            ->where('ScheduleID', $validated['ScheduleID'])
            ->first();

        if (! $assignment) {
            return redirect()
                ->back()
                ->with('open_driver', $driver->UserID)
                ->with('error', 'That schedule is not assigned to ' . $driver->UserName . '.');
        }

        $label = $assignment->schedule ? $this->label($assignment->schedule) : 'the schedule';
        $scheduleId = $assignment->ScheduleID;

        $assignment->delete();

        $posted = Announcement::auto('driver_removed', [
            'Title'        => 'Schedule removed: ' . $label,
            'Message'      => 'You are no longer assigned to ' . $label . '. It will no longer appear in your assignments.',
            'Category'     => 'Schedule Change',
            'Priority'     => 'Normal',
            'Audience'     => 'bus_driver',
            'TargetUserID' => $driver->UserID,
            'ScheduleID'   => $scheduleId,
        ]);

        return redirect()
            ->back()
            ->with('open_driver', $driver->UserID)
            ->with('success', $label . ' removed from ' . $driver->UserName . '.'
                . ($posted ? ' ' . $driver->UserName . ' will see an announcement in the app.' : ''));
    }


    /* ==========================================================
       HELPERS
    ========================================================== */

    protected function drivers()
    {
        return User::where('UserRole', 'bus_driver');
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

    protected function overlaps(BusSchedule $a, BusSchedule $b): bool
    {
        if ($a->Day !== $b->Day || ! $a->StartTime || ! $a->EndTime || ! $b->StartTime || ! $b->EndTime) {
            return false;
        }

        return $a->StartTime->format('H:i') < $b->EndTime->format('H:i')
            && $a->EndTime->format('H:i') > $b->StartTime->format('H:i');
    }

    
}