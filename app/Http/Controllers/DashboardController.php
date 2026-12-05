<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\BusCheckIn;
use App\Models\BusOperation;
use App\Models\BusSchedule;
use App\Models\ReportFeedback;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    /** Seconds since the last GPS update before a trip shows "No signal". */
    const LIVE_SECONDS = 60;

    /** Rows shown in the dashboard lists. */
    const SCHEDULE_LIMIT = 8;
    const REPORT_LIMIT = 5;

    /** Chip colour per issue report type (same types as the API, minus Feedback). */
    const REPORT_TYPE_CLASSES = [
        'Bus Delay'        => 'db-type-delay',
        'Driver Behaviour' => 'db-type-driver',
        'Bus Condition'    => 'db-type-condition',
        'Overcrowding'     => 'db-type-crowd',
        'App Issue'        => 'db-type-app',
        'Other'            => 'db-type-other',
    ];

    /**
     * Display the administrator dashboard.
     */
    public function index()
    {
        $now       = now();
        $today     = $now->toDateString();
        $weekStart = $now->copy()->subDays(6)->toDateString();

        $kpi            = $this->todayKpis($today, $weekStart);
        $snapshot       = $this->snapshot($kpi['buses_on_trip']);
        $todaySchedules = $this->todaySchedules($now);

        return view('admin.dashboard', [
            'now'            => $now,
            'kpi'            => $kpi,
            'snapshot'       => $snapshot,
            'attention'      => $this->attention($snapshot, $todaySchedules),
            'liveTrips'      => $this->liveTrips($now),
            'schedules'      => $todaySchedules->take(self::SCHEDULE_LIMIT)->values(),
            'schedulesTotal' => $todaySchedules->count(),
            'latestReports'  => $this->latestReports($now),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Today's KPI cards (same rules as the Trip Reports tab)
    |--------------------------------------------------------------------------
    */

    private function todayKpis(string $today, string $weekStart): array
    {
        $tripsTotal     = BusOperation::startedBetween($today, $today)->count();
        $tripsRunning   = BusOperation::startedBetween($today, $today)->running()->count();
        $tripsCompleted = BusOperation::startedBetween($today, $today)
            ->where('OperationStatus', 'Completed')
            ->count();

        // Unique students who checked in on a trip that started today.
        $boardings = BusCheckIn::whereHas('operation', function ($q) use ($today) {
            $q->startedBetween($today, $today);
        })->distinct()->count('UserID');

        // Ratings on today's trips.
        $ratingsToday = ReportFeedback::whereNotNull('Rating')
            ->whereHas('busOperation', function ($q) use ($today) {
                $q->startedBetween($today, $today);
            });

        $avgToday    = (clone $ratingsToday)->avg('Rating');
        $ratingCount = (clone $ratingsToday)->count();

        // Ratings on trips from the last 7 days (including today).
        $avgWeek = ReportFeedback::whereNotNull('Rating')
            ->whereHas('busOperation', function ($q) use ($weekStart, $today) {
                $q->startedBetween($weekStart, $today);
            })
            ->avg('Rating');

        // Issue reports (every type except Feedback) submitted today.
        $issuesToday = ReportFeedback::where('ReportFeedbackType', '!=', 'Feedback')
            ->whereDate('CreatedDate', $today)
            ->count();

        return [
            'trips_total'      => $tripsTotal,
            'trips_running'    => $tripsRunning,
            'trips_completed'  => $tripsCompleted,
            'boardings'        => $boardings,
            'avg_today'        => $avgToday !== null ? number_format((float) $avgToday, 1) : null,
            'rating_count'     => $ratingCount,
            'avg_week'         => $avgWeek !== null ? number_format((float) $avgWeek, 1) : null,
            'issues_today'     => $issuesToday,
            'buses_on_trip'    => BusOperation::running()->whereNotNull('BusID')->distinct()->count('BusID'),
            'buses_in_service' => Bus::where('BusStatus', 'Active')->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Live Now: trips running right now (actual driver and bus)
    |--------------------------------------------------------------------------
    */

    private function liveTrips(Carbon $now): array
    {
        return BusOperation::running()
            ->with(['driver', 'bus', 'schedule', 'busRoute.route'])
            ->withCount([
                'busCheckIns as passengers' => function ($q) {
                    $q->where('CheckInStatus', 'Checked In');
                },
            ])
            ->orderBy('StartTime')
            ->get()
            ->map(function ($operation) use ($now) {
                if ($operation->Latitude === null || $operation->Longitude === null || $operation->Time === null) {
                    $signalLabel = 'Waiting for GPS';
                    $signalClass = 'db-chip-grey';
                } elseif ($operation->Time->diffInSeconds($now) <= self::LIVE_SECONDS) {
                    $signalLabel = 'Live';
                    $signalClass = 'db-chip-green';
                } else {
                    $signalLabel = 'No signal';
                    $signalClass = 'db-chip-amber';
                }

                $capacity   = $operation->bus?->Capacity;
                $passengers = (int) $operation->passengers;

                return [
                    'plate'        => $operation->bus?->BusPlateNo ?? 'No bus',
                    'driver'       => $operation->driver?->UserName ?? 'Unknown driver',
                    'schedule'     => $this->scheduleLabel($operation->schedule),
                    'stop'         => $operation->Stop ?: ($operation->busRoute?->route?->RouteName ?? '—'),
                    'passengers'   => $passengers,
                    'capacity'     => $capacity,
                    'full'         => $capacity > 0 && $passengers >= $capacity,
                    'signal_label' => $signalLabel,
                    'signal_class' => $signalClass,
                    'updated'      => $operation->Time ? $this->agoText($operation->Time, $now) : null,
                    'since'        => $operation->StartTime ? $operation->StartTime->format('h:i A') : '—',
                ];
            })
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Today's Schedules (Active, Day = today)
    |--------------------------------------------------------------------------
    */

    private function todaySchedules(Carbon $now): Collection
    {
        $today   = $now->toDateString();
        $nowTime = $now->format('H:i');

        return BusSchedule::where('Day', $now->format('l'))
            ->where('Status', 'Active')
            ->with([
                'bus',
                'driverSchedules.user',
                'busRoutes' => function ($q) {
                    $q->orderBy('RouteSequence')->orderBy('BusRouteID');
                },
                'busRoutes.route',
            ])
            ->withCount([
                'activeOperations as running_count',
                'busOperations as trips_today' => function ($q) use ($today) {
                    $q->whereDate('StartTime', $today);
                },
            ])
            ->orderBy('StartTime')
            ->get()
            ->map(function ($schedule) use ($nowTime) {
                $start = $this->hm($schedule->StartTime);
                $end   = $this->hm($schedule->EndTime);

                $stops   = $schedule->busRoutes->map(fn ($busRoute) => $busRoute->route?->RouteName)->filter()->values();
                $drivers = $schedule->driverSchedules->map(fn ($assignment) => $assignment->user?->UserName)->filter()->values();

                if ($schedule->running_count > 0) {
                    $statusLabel = $schedule->running_count > 1
                        ? 'Running · ' . $schedule->running_count . ' buses'
                        : 'Running';
                    $statusClass = 'db-chip-green';
                } elseif ($nowTime >= $end) {
                    if ($schedule->trips_today > 0) {
                        $statusLabel = 'Done';
                        $statusClass = 'db-chip-grey';
                    } else {
                        $statusLabel = 'Ended · no trip';
                        $statusClass = 'db-chip-amber';
                    }
                } elseif ($nowTime >= $start) {
                    $statusLabel = 'Due · no trip yet';
                    $statusClass = 'db-chip-amber';
                } else {
                    $statusLabel = 'Upcoming';
                    $statusClass = 'db-chip-blue';
                }

                return [
                    'id'                 => $schedule->ScheduleID,
                    'time'               => $start . ' – ' . $end,
                    'route'              => $stops->implode(' → '),
                    'stop_count'         => $stops->count(),
                    'drivers'            => $drivers->take(2)->implode(', '),
                    'drivers_more'       => max($drivers->count() - 2, 0),
                    'driver_count'       => $drivers->count(),
                    'bus'                => $schedule->bus?->BusPlateNo,
                    'bus_not_in_service' => $schedule->bus !== null && $schedule->bus->BusStatus !== 'Active',
                    'trips_today'        => (int) $schedule->trips_today,
                    'status_label'       => $statusLabel,
                    'status_class'       => $statusClass,
                ];
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Latest issue reports (any date, newest first)
    |--------------------------------------------------------------------------
    */

    private function latestReports(Carbon $now): array
    {
        return ReportFeedback::with(['user', 'busOperation.bus', 'busOperation.schedule'])
            ->where('ReportFeedbackType', '!=', 'Feedback')
            ->orderByDesc('CreatedDate')
            ->orderByDesc('CreatedTime')
            ->orderByDesc('ReportFeedbackID')
            ->take(self::REPORT_LIMIT)
            ->get()
            ->map(function ($report) use ($now) {
                $operation = $report->busOperation;

                return [
                    'type'        => $report->ReportFeedbackType,
                    'class'       => self::REPORT_TYPE_CLASSES[$report->ReportFeedbackType] ?? 'db-type-other',
                    'description' => Str::limit((string) $report->Description, 90),
                    'student'     => $report->user?->UserName ?? 'Unknown student',
                    'trip'        => $operation
                        ? ($operation->bus?->BusPlateNo ?? 'No bus') . ' · ' . $this->scheduleLabel($operation->schedule)
                        : 'General',
                    'when'        => $this->reportWhen($report, $now),
                ];
            })
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | System snapshot tiles
    |--------------------------------------------------------------------------
    */

    private function snapshot(int $busesOnTrip): array
    {
        $studentsTotal    = User::where('UserRole', 'student')->count();
        $studentsVerified = User::where('UserRole', 'student')->where('IsVerify', true)->count();

        $driversTotal  = User::where('UserRole', 'bus_driver')->count();
        $driversActive = User::where('UserRole', 'bus_driver')->where('AccountStatus', 'Active')->count();

        $busesTotal     = Bus::count();
        $busesInService = Bus::where('BusStatus', 'Active')->count();

        $schedulesTotal  = BusSchedule::count();
        $schedulesActive = BusSchedule::where('Status', 'Active')->count();

        return [
            'students_pending'     => $studentsTotal - $studentsVerified,
            'buses_not_in_service' => $busesTotal - $busesInService,

            'tiles' => [
                [
                    'title'     => 'Students',
                    'icon'      => 'bi-people',
                    'tone'      => 'db-icon-blue',
                    'total'     => $studentsTotal,
                    'url'       => route('users.index', ['role' => 'student']),
                    'lines'     => [
                        ['Verified', $studentsVerified],
                        ['Pending', $studentsTotal - $studentsVerified],
                    ],
                    'bar_label' => 'Verified',
                    'bar'       => $this->pct($studentsVerified, $studentsTotal),
                    'bar_class' => 'db-bar-blue',
                ],
                [
                    'title'     => 'Bus Drivers',
                    'icon'      => 'bi-person-badge',
                    'tone'      => 'db-icon-green',
                    'total'     => $driversTotal,
                    'url'       => route('drivers.index'),
                    'lines'     => [
                        ['Active', $driversActive],
                        ['Inactive', $driversTotal - $driversActive],
                    ],
                    'bar_label' => 'Active',
                    'bar'       => $this->pct($driversActive, $driversTotal),
                    'bar_class' => 'db-bar-green',
                ],
                [
                    'title'     => 'Buses',
                    'icon'      => 'bi-bus-front',
                    'tone'      => 'db-icon-cyan',
                    'total'     => $busesTotal,
                    'url'       => route('buses.index'),
                    'lines'     => [
                        ['In Service', $busesInService],
                        ['Not in Service', $busesTotal - $busesInService],
                        ['On Trip now', $busesOnTrip],
                    ],
                    'bar_label' => 'In Service',
                    'bar'       => $this->pct($busesInService, $busesTotal),
                    'bar_class' => 'db-bar-cyan',
                ],
                [
                    'title'     => 'Schedules',
                    'icon'      => 'bi-calendar-week',
                    'tone'      => 'db-icon-purple',
                    'total'     => $schedulesTotal,
                    'url'       => route('schedules.index'),
                    'lines'     => [
                        ['Active', $schedulesActive],
                        ['Inactive', $schedulesTotal - $schedulesActive],
                    ],
                    'bar_label' => 'Active',
                    'bar'       => $this->pct($schedulesActive, $schedulesTotal),
                    'bar_class' => 'db-bar-purple',
                ],
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Needs attention chips (only items with a count above 0)
    |--------------------------------------------------------------------------
    */

    private function attention(array $snapshot, Collection $schedules): array
    {
        $items = [
            [
                'count' => $snapshot['students_pending'],
                'label' => 'Pending student verification',
                'icon'  => 'bi-person-check',
                'url'   => route('users.index', ['role' => 'student']),
            ],
            [
                'count' => $schedules->where('stop_count', '<', 2)->count(),
                'label' => "Today's schedules without enough stops",
                'icon'  => 'bi-signpost-2',
                'url'   => route('bus-routes.index', ['filter' => 'nostops']),
            ],
            [
                'count' => $schedules->where('driver_count', 0)->count(),
                'label' => "Today's schedules with no assigned driver",
                'icon'  => 'bi-person-badge',
                'url'   => route('drivers.index'),
            ],
            [
                'count' => $snapshot['buses_not_in_service'],
                'label' => 'Buses Not in Service',
                'icon'  => 'bi-tools',
                'url'   => route('buses.index'),
            ],
        ];

        return array_values(array_filter($items, fn ($item) => $item['count'] > 0));
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    // "Monday 07:30-09:00", the same label as the other modules.
    private function scheduleLabel(?BusSchedule $schedule): string
    {
        if (! $schedule) {
            return 'Unknown schedule';
        }

        return $schedule->Day . ' ' . $this->hm($schedule->StartTime) . '-' . $this->hm($schedule->EndTime);
    }

    // "HH:MM" from a time string or a Carbon value.
    private function hm($value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i');
        }

        return substr((string) $value, 0, 5);
    }

    private function agoText(Carbon $time, Carbon $now): string
    {
        $seconds = $time->diffInSeconds($now);

        if ($seconds < 60) {
            return $seconds . 's ago';
        }

        if ($seconds < 3600) {
            return intdiv($seconds, 60) . ' min ago';
        }

        return intdiv($seconds, 3600) . ' h ago';
    }

    // "Today, 14:05" / "Yesterday, 09:10" / "30 Oct, 16:20"
    private function reportWhen(ReportFeedback $report, Carbon $now): string
    {
        $time = $report->CreatedTime ? substr((string) $report->CreatedTime, 0, 5) : '';

        if (! $report->CreatedDate) {
            return $time;
        }

        $date = $report->CreatedDate instanceof DateTimeInterface
            ? Carbon::instance($report->CreatedDate)
            : Carbon::parse($report->CreatedDate);

        if ($date->isSameDay($now)) {
            $day = 'Today';
        } elseif ($date->isSameDay($now->copy()->subDay())) {
            $day = 'Yesterday';
        } else {
            $day = $date->format('j M');
        }

        return $time !== '' ? $day . ', ' . $time : $day;
    }

    private function pct(int $part, int $total): int
    {
        return $total > 0 ? (int) round($part / $total * 100) : 0;
    }
}