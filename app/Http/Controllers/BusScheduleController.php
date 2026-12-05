<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\BusSchedule;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BusScheduleController extends Controller
{
    public const DAYS = [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
        'Sunday',
    ];

    public const STATUSES = ['Active', 'Inactive'];

    public const FILTERS = ['all', 'active', 'inactive', 'nobus', 'running'];


    /**
     * Display all bus schedules (with search, filters and modal data).
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $day = $request->query('day');
        $filter = $request->query('filter', 'all');

        if (! in_array($day, self::DAYS, true)) {
            $day = null;
        }

        if (! in_array($filter, self::FILTERS, true)) {
            $filter = 'all';
        }

        $query = BusSchedule::query()
            ->with([
                'bus',
                'driverSchedules.user',
                'activeOperations.bus',
                'activeOperations.driver',
            ])
            ->withCount([
                'busRoutes as stops_count',
                'driverSchedules as drivers_count',
                'busOperations as trips_count',
                'activeOperations as active_trips_count',
            ]);

        // Search: driver name or bus plate (spaces ignored)
        if ($search !== '') {
            $plate = str_replace(' ', '', strtoupper($search));

            $query->where(function ($q) use ($search, $plate) {
                $q->whereHas('driverSchedules.user', function ($u) use ($search) {
                    $u->where('UserName', 'like', '%' . $search . '%');
                })
                ->orWhereHas('bus', function ($b) use ($plate) {
                    $b->whereRaw("REPLACE(BusPlateNo, ' ', '') LIKE ?", ['%' . $plate . '%']);
                });
            });
        }

        if ($day) {
            $query->where('Day', $day);
        }

        switch ($filter) {
            case 'active':
                $query->where('Status', 'Active');
                break;
            case 'inactive':
                $query->where('Status', '!=', 'Active');
                break;
            case 'nobus':
                $query->whereNull('BusID');
                break;
            case 'running':
                $query->whereHas('activeOperations');
                break;
        }

        $dayOrder = "'" . implode("','", self::DAYS) . "'";

        $schedules = $query
            ->orderByRaw("FIELD(Day, {$dayOrder})")
            ->orderBy('StartTime')
            ->orderBy('EndTime')
            ->paginate(10)
            ->withQueryString();

        // Ordered stop names for the schedules on this page
        $scheduleIds = $schedules->getCollection()->pluck('ScheduleID');

        $stops = DB::table('bus_routes')
            ->join('routes', 'routes.RouteID', '=', 'bus_routes.RouteID')
            ->whereIn('bus_routes.ScheduleID', $scheduleIds)
            ->orderBy('bus_routes.RouteSequence')
            ->orderBy('bus_routes.BusRouteID')
            ->get([
                'bus_routes.ScheduleID',
                'routes.RouteName',
            ])
            ->groupBy('ScheduleID');

        $today = now()->format('l');

        // Data used by the table (driver names) and the details / edit / delete modals
        $details = $schedules->getCollection()->mapWithKeys(function ($schedule) use ($stops, $today) {
            $scheduleStops = $stops->get($schedule->ScheduleID, collect());

            return [
                $schedule->ScheduleID => [
                    'id' => $schedule->ScheduleID,
                    'label' => $this->label($schedule),
                    'day' => $schedule->Day,
                    'isToday' => $schedule->Day === $today,
                    'start' => $schedule->StartTime?->format('H:i'),
                    'end' => $schedule->EndTime?->format('H:i'),
                    'status' => $schedule->Status,
                    'busId' => $schedule->BusID,
                    'busPlate' => $schedule->bus?->BusPlateNo,
                    'busInService' => $schedule->bus ? $schedule->bus->BusStatus === 'Active' : null,
                    'stops' => $scheduleStops->pluck('RouteName')->values(),
                    'drivers' => $schedule->driverSchedules
                        ->map(fn ($ds) => $ds->user?->UserName)
                        ->filter()
                        ->sort()
                        ->values(),
                    'tripsCount' => $schedule->trips_count,
                    'activeTrips' => $schedule->activeOperations->map(fn ($op) => [
                        'bus' => $op->bus?->BusPlateNo ?? 'Unknown bus',
                        'driver' => $op->driver?->UserName ?? 'Unknown driver',
                        'stop' => $op->Stop ?: '-',
                        'started' => $op->StartTime?->format('H:i'),
                    ])->values(),
                    'updateUrl' => route('schedules.update', $schedule->ScheduleID),
                    'deleteUrl' => route('schedules.destroy', $schedule->ScheduleID),
                ],
            ];
        });

        // Only In Service buses can be chosen as the planned bus
        $buses = Bus::where('BusStatus', 'Active')
            ->orderBy('BusPlateNo')
            ->get(['BusID', 'BusPlateNo']);

        $summary = [
            'all' => BusSchedule::count(),
            'active' => BusSchedule::where('Status', 'Active')->count(),
            'inactive' => BusSchedule::where('Status', '!=', 'Active')->count(),
            'nobus' => BusSchedule::whereNull('BusID')->count(),
            'running' => BusSchedule::whereHas('activeOperations')->count(),
        ];

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'details' => $details,
            'buses' => $buses,
            'summary' => $summary,
            'search' => $search,
            'day' => $day,
            'filter' => $filter,
            'today' => $today,
            'days' => self::DAYS,
            'statuses' => self::STATUSES,
            'editOld' => $this->editOldInput($request),
        ]);
    }


    /**
     * Store a newly created schedule.
     */
    public function store(Request $request)
    {
        $validated = $request->validateWithBag(
            'addSchedule',
            $this->rules(),
            $this->messages(),
            $this->attributes()
        );

        $validated['BusID'] = $validated['BusID'] ?? null;
        $validated['ScheduleName'] = $this->makeName($validated);

        $schedule = BusSchedule::create($validated);

        $warnings = $this->planWarnings($schedule);

        $redirect = redirect()
            ->route('schedules.index')
            ->with('success', 'Bus schedule ' . $this->label($schedule) . ' created successfully.');

        if ($warnings) {
            $redirect->with('warning', implode(' ', $warnings));
        }

        return $redirect;
    }


    /**
     * Update the specified schedule.
     */
    public function update(Request $request, $id)
    {
        $schedule = BusSchedule::findOrFail($id);

        $validated = $request->validateWithBag(
            'editSchedule',
            $this->rules($schedule->BusID),
            $this->messages(),
            $this->attributes()
        );

        $validated['BusID'] = $validated['BusID'] ?? null;
        $validated['ScheduleName'] = $this->makeName($validated);

        $isRunning = $schedule->activeOperations()->exists();
        $wasActive = $schedule->Status === 'Active';

        $schedule->update($validated);

        $warnings = $this->planWarnings($schedule);

        if ($isRunning && $schedule->Status !== 'Active') {
            $warnings[] = 'Trips already running on this schedule will finish normally, but drivers cannot start new trips on it.';
        }

        $success = 'Bus schedule ' . $this->label($schedule) . ' updated successfully.';

        $announced = $this->announceStatusChange($schedule, $wasActive);

        if ($announced) {
            $success .= ' ' . $announced;
        }

        $redirect = redirect()
            ->back()
            ->with('success', $success);

        if ($warnings) {
            $redirect->with('warning', implode(' ', $warnings));
        }

        return $redirect;
    }


    /**
     * Remove the specified schedule.
     * Blocked when the schedule has any trip (running or history),
     * because deleting would cascade to bus_operations and check-ins.
     */
    public function destroy($id)
    {
        $schedule = BusSchedule::withCount([
            'busOperations',
            'activeOperations',
        ])->findOrFail($id);

        $label = $this->label($schedule);

        if ($schedule->active_operations_count > 0) {
            return redirect()
                ->back()
                ->with('error', 'Schedule ' . $label . ' is running right now. Wait until its trips are completed.');
        }

        if ($schedule->bus_operations_count > 0) {
            return redirect()
                ->back()
                ->with('error', 'Schedule ' . $label . ' has ' . $schedule->bus_operations_count . ' trip(s) in its history and cannot be deleted. Set it to Inactive instead.');
        }

        DB::transaction(function () use ($schedule) {
            // bus_routes and driver_schedules are removed by cascade
            $schedule->delete();
        });

        return redirect()
            ->back()
            ->with('success', 'Bus schedule ' . $label . ' deleted successfully.');
    }


    /**
     * Validation rules. $currentBusId lets an edit keep its current
     * planned bus even if that bus is now Not in Service.
     */
    protected function rules(?int $currentBusId = null): array
    {
        return [
            'Day' => ['required', Rule::in(self::DAYS)],
            'StartTime' => ['required', 'date_format:H:i'],
            'EndTime' => ['required', 'date_format:H:i', 'after:StartTime'],
            'Status' => ['required', Rule::in(self::STATUSES)],
            'BusID' => [
                'nullable',
                'integer',
                Rule::exists('buses', 'BusID')->where(function ($q) use ($currentBusId) {
                    $q->where('BusStatus', 'Active');

                    if ($currentBusId) {
                        $q->orWhere('BusID', $currentBusId);
                    }
                }),
            ],
        ];
    }


    protected function messages(): array
    {
        return [
            'Day.in' => 'Please choose a valid day.',
            'EndTime.after' => 'The end time must be later than the start time.',
            'BusID.exists' => 'Choose a bus that is In Service, or "No fixed bus".',
        ];
    }


    protected function attributes(): array
    {
        return [
            'StartTime' => 'start time',
            'EndTime' => 'end time',
            'BusID' => 'planned bus',
        ];
    }


    /**
     * ScheduleName is required in the database but no longer typed by
     * the admin, so it is built from day + time, e.g. "Monday 07:30-09:00".
     */
    protected function makeName(array $data): string
    {
        return $data['Day'] . ' ' . $data['StartTime'] . '-' . $data['EndTime'];
    }


    /**
     * Display label for a schedule, e.g. "Monday 07:30-09:00".
     */
    protected function label(BusSchedule $schedule): string
    {
        return $schedule->Day . ' '
            . ($schedule->StartTime?->format('H:i') ?? '--:--') . '-'
            . ($schedule->EndTime?->format('H:i') ?? '--:--');
    }


    /**
     * Non-blocking warnings about the plan.
     */
    protected function planWarnings(BusSchedule $schedule): array
    {
        $warnings = [];

        $schedule->load('bus');

        if (! $schedule->bus) {
            return $warnings;
        }

        $plate = $schedule->bus->BusPlateNo;

        if ($schedule->bus->BusStatus !== 'Active') {
            $warnings[] = 'Planned bus ' . $plate . ' is Not in Service; drivers will need to pick another bus when they start the trip.';
        }

        if ($schedule->Status === 'Active') {
            $clashes = BusSchedule::where('ScheduleID', '!=', $schedule->ScheduleID)
                ->where('BusID', $schedule->BusID)
                ->where('Status', 'Active')
                ->where('Day', $schedule->Day)
                ->where('StartTime', '<', $schedule->EndTime->format('H:i:s'))
                ->where('EndTime', '>', $schedule->StartTime->format('H:i:s'))
                ->get()
                ->map(fn ($s) => $this->label($s));

            if ($clashes->isNotEmpty()) {
                $warnings[] = 'Bus ' . $plate . ' is also planned on ' . $clashes->implode(', ') . ' (overlapping time).';
            }
        }

        return $warnings;
    }

    /**
     * Automatic announcement when a schedule is set Inactive (cancelled)
     * or back to Active. Day/time/bus edits post nothing.
     */
    protected function announceStatusChange(BusSchedule $schedule, bool $wasActive): ?string
    {
        $isActive = $schedule->Status === 'Active';

        if ($wasActive === $isActive) {
            return null;
        }

        $label = $this->label($schedule);
        $route = Announcement::routeText($schedule->ScheduleID);
        $routePart = $route !== '' ? " ({$route})" : '';

        if (! $isActive) {
            $posted = Announcement::auto('schedule_inactive', [
                'Title'      => "{$label} trip is cancelled",
                'Message'    => "The {$label} shuttle{$routePart} will not run until further notice. Please plan to take another trip.",
                'Category'   => 'Schedule Change',
                'Priority'   => 'Important',
                'Audience'   => 'all',
                'ScheduleID' => $schedule->ScheduleID,
            ]);

            return $posted ? 'A "trip cancelled" announcement was posted to all users.' : null;
        }

        $ended = Announcement::expireAuto(['schedule_inactive'], ['ScheduleID' => $schedule->ScheduleID]);

        if ($ended === 0) {
            return null;
        }

        $posted = Announcement::auto('schedule_active', [
            'Title'      => "{$label} trip is running again",
            'Message'    => "The {$label} shuttle{$routePart} is running again as usual.",
            'Category'   => 'Schedule Change',
            'Priority'   => 'Normal',
            'Audience'   => 'all',
            'ScheduleID' => $schedule->ScheduleID,
        ]);

        return $posted
            ? 'The "trip cancelled" announcement was ended and a "running again" announcement was posted.'
            : 'The "trip cancelled" announcement was ended.';
    }


    /**
     * Old input for reopening the edit modal after a validation error.
     */
    protected function editOldInput(Request $request): ?array
    {
        $errors = session('errors');

        if (! $errors || ! $errors->hasBag('editSchedule') || ! $errors->getBag('editSchedule')->any()) {
            return null;
        }

        $id = $request->old('edit_schedule_id');

        if (! $id) {
            return null;
        }

        return [
            'id' => (int) $id,
            'action' => route('schedules.update', $id),
            'day' => $request->old('Day'),
            'start' => $request->old('StartTime'),
            'end' => $request->old('EndTime'),
            'status' => $request->old('Status'),
            'busId' => $request->old('BusID'),
        ];
    }
}