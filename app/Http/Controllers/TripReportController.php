<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\BusCheckIn;
use App\Models\BusOperation;
use App\Models\ReportFeedback;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TripReportController extends Controller
{
    /**
     * Longest date range allowed in one report.
     */
    private const MAX_DAYS = 31;

    /**
     * Everything one trip row needs (actual bus/driver, stops, students, feedback).
     */
    private const RELATIONS = [
        'schedule.busRoutes.route',
        'bus',
        'driver',
        'busCheckIns.user',
        'reportFeedbacks.user',
    ];

    private const STATUS_LABELS = [
        'Active'    => 'Running',
        'Completed' => 'Completed',
    ];

    /**
     * Trip Reports tab.
     */
    public function index(Request $request)
    {
        $f = $this->filters($request);

        $operations = $this->tripQuery($f)
            ->with(self::RELATIONS)
            ->orderBy('StartTime')
            ->orderBy('OperationID')
            ->paginate(20)
            ->withQueryString();

        // Contact numbers are shown on screen only
        $trips = $operations->getCollection()
            ->map(fn (BusOperation $operation) => $this->tripRow($operation, true))
            ->values();

        $params = $this->queryParams($f);

        return view('admin.reports-feedback.trips', [
            'operations'   => $operations,
            'trips'        => $trips,
            'tripData'     => $trips->keyBy('id'),
            'summary'      => $this->summary($f),
            'filters'      => $f,
            'params'       => $params,
            'rangeLabel'   => $this->rangeLabel($f),
            'multiDay'     => !$f['from']->isSameDay($f['to']),
            'quickRanges'  => $this->quickRanges($f, $params),
            'buses'        => Bus::orderBy('BusPlateNo')->get(['BusID', 'BusPlateNo']),
            'drivers'      => User::where('UserRole', 'bus_driver')->orderBy('UserName')->get(['UserID', 'UserName']),
            'statusLabels' => self::STATUS_LABELS,
        ]);
    }

    /**
     * Printable day/range report (browser Print / Save as PDF).
     * ?students=1 adds the student list of every trip.
     */
    public function print(Request $request)
    {
        $f = $this->filters($request);

        $trips = $this->tripQuery($f)
            ->with(self::RELATIONS)
            ->orderBy('StartTime')
            ->orderBy('OperationID')
            ->get()
            ->map(fn (BusOperation $operation) => $this->tripRow($operation, false))
            ->values();

        return view('admin.reports-feedback.trips-print', [
            'title'        => 'Shuttle Trip Report',
            'rangeLabel'   => $this->rangeLabel($f),
            'filterLabels' => $this->filterLabels($f),
            'notice'       => $f['notice'],
            'summary'      => $this->summary($f),
            'trips'        => $trips,
            'showStudents' => $request->boolean('students'),
            'singleTrip'   => false,
            'multiDay'     => !$f['from']->isSameDay($f['to']),
            'generatedAt'  => now()->format('d M Y, h:i A'),
            'generatedBy'  => optional(auth()->user())->UserName ?? 'Administrator',
        ]);
    }

    /**
     * Printable student (passenger) list for one trip.
     */
    public function printStudents($operation)
    {
        $operation = BusOperation::with(self::RELATIONS)->findOrFail($operation);

        $trip = $this->tripRow($operation, false);

        return view('admin.reports-feedback.trips-print', [
            'title'        => 'Trip Passenger List',
            'rangeLabel'   => $trip['date'],
            'filterLabels' => [],
            'notice'       => null,
            'summary'      => null,
            'trips'        => collect([$trip]),
            'showStudents' => true,
            'singleTrip'   => true,
            'multiDay'     => false,
            'generatedAt'  => now()->format('d M Y, h:i A'),
            'generatedBy'  => optional(auth()->user())->UserName ?? 'Administrator',
        ]);
    }

    /**
     * Excel export: Summary, Trips and Students sheets (no phone numbers).
     */
    public function export(Request $request)
    {
        $f = $this->filters($request);

        $trips = $this->tripQuery($f)
            ->with(self::RELATIONS)
            ->orderBy('StartTime')
            ->orderBy('OperationID')
            ->get()
            ->map(fn (BusOperation $operation) => $this->tripRow($operation, false))
            ->values();

        $summary      = $this->summary($f);
        $filterLabels = $this->filterLabels($f);

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Summary
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Summary');

        $sheet->fromArray([
            ['StudyRide Shuttle Trip Report'],
            ['Period', $this->rangeLabel($f)],
            ['Filters', $filterLabels ? implode(', ', $filterLabels) : 'None'],
            ['Generated', now()->format('d M Y, h:i A')],
            [null],
            ['Trips', $summary['trips']],
            ['Completed', $summary['completed']],
            ['Running', $summary['running']],
            ['Student boardings', $summary['boardings']],
            ['Unique students', $summary['students']],
            ['Average rating', $summary['avg_rating'] ?? '-'],
            ['Ratings', $summary['ratings']],
            ['Issue reports', $summary['reports']],
        ], null, 'A1', true);

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2:A13')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(22);
        $sheet->getColumnDimension('B')->setWidth(45);

        // Sheet 2: Trips
        $tripSheet = $spreadsheet->createSheet();
        $tripSheet->setTitle('Trips');

        $this->fillSheet($tripSheet, [
            'Trip ID', 'Date', 'Started', 'Ended', 'Duration', 'Status', 'Schedule', 'Bus Plate',
            'Driver', 'Route', 'Stops', 'Students', 'Checked Out', 'Avg Rating', 'Ratings', 'Issue Reports',
        ], $trips->map(fn ($t) => [
            $t['id'],
            $t['date_plain'],
            $t['started'],
            $t['ended'] ?? '-',
            $t['duration'] ?? '-',
            $t['status_label'],
            $t['schedule'],
            $t['plate'],
            $t['driver'],
            implode(' → ', $t['stops']),
            count($t['stops']),
            $t['students_count'],
            $t['checked_out'],
            $t['rating_avg'] ?? '-',
            $t['ratings_count'],
            $t['reports_count'],
        ])->all());

        // Sheet 3: Students (one row per check-in)
        $studentRows = [];

        foreach ($trips as $t) {
            foreach ($t['students'] as $s) {
                $studentRows[] = [
                    $t['id'],
                    $t['date_plain'],
                    $t['schedule'],
                    $t['plate'],
                    $t['driver'],
                    $s['no'],
                    $s['name'],
                    $s['matric'],
                    $s['time'],
                    $s['status'],
                    $s['rating'] ?? '-',
                    $s['comment'] ?? '',
                ];
            }
        }

        $studentSheet = $spreadsheet->createSheet();
        $studentSheet->setTitle('Students');

        $this->fillSheet($studentSheet, [
            'Trip ID', 'Date', 'Schedule', 'Bus Plate', 'Driver', 'No',
            'Student Name', 'Matric No', 'Check-in Time', 'Check-in Status', 'Rating', 'Feedback',
        ], $studentRows);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'StudyRide_Trip_Report_' . $f['from']->format('Y-m-d')
            . ($f['from']->isSameDay($f['to']) ? '' : '_to_' . $f['to']->format('Y-m-d'))
            . '.xlsx';

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /* ==========================================================
       HELPERS
    =========================================================== */

    /**
     * Validate and normalise the filters (default: today).
     */
    private function filters(Request $request): array
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date',
            'bus'       => 'nullable|integer',
            'driver'    => 'nullable|integer',
            'status'    => 'nullable|in:Active,Completed',
        ]);

        $from = $request->filled('date_from')
            ? Carbon::parse($request->input('date_from'))->startOfDay()
            : Carbon::today();

        $to = $request->filled('date_to')
            ? Carbon::parse($request->input('date_to'))->startOfDay()
            : $from->copy();

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        $notice = null;

        if ($from->diffInDays($to) > self::MAX_DAYS - 1) {
            $to     = $from->copy()->addDays(self::MAX_DAYS - 1);
            $notice = 'A report can cover at most ' . self::MAX_DAYS . ' days, so the range was shortened to '
                . $from->format('d M Y') . ' – ' . $to->format('d M Y') . '.';
        }

        return [
            'from'   => $from,
            'to'     => $to,
            'bus'    => $request->filled('bus') ? (int) $request->input('bus') : null,
            'driver' => $request->filled('driver') ? (int) $request->input('driver') : null,
            'status' => $request->input('status') ?: null,
            'notice' => $notice,
        ];
    }

    /**
     * Trips that STARTED within the range, plus optional filters.
     */
    private function tripQuery(array $f)
    {
        return BusOperation::query()
            ->whereDate('StartTime', '>=', $f['from']->toDateString())
            ->whereDate('StartTime', '<=', $f['to']->toDateString())
            ->when($f['bus'], fn ($q, $bus) => $q->where('BusID', $bus))
            ->when($f['driver'], fn ($q, $driver) => $q->where('UserID', $driver))
            ->when($f['status'], fn ($q, $status) => $q->where('OperationStatus', $status));
    }

    /**
     * Totals for the whole range (not only the current page).
     */
    private function summary(array $f): array
    {
        $ids = $this->tripQuery($f)->pluck('OperationID');

        $statuses = $this->tripQuery($f)
            ->selectRaw('OperationStatus, COUNT(*) as total')
            ->groupBy('OperationStatus')
            ->pluck('total', 'OperationStatus');

        $average = ReportFeedback::whereIn('BusOperationID', $ids)->whereNotNull('Rating')->avg('Rating');

        return [
            'trips'      => $ids->count(),
            'completed'  => (int) ($statuses['Completed'] ?? 0),
            'running'    => (int) ($statuses['Active'] ?? 0),
            'boardings'  => BusCheckIn::whereIn('OperationID', $ids)->count(),
            'students'   => BusCheckIn::whereIn('OperationID', $ids)->distinct()->count('UserID'),
            'avg_rating' => $average !== null ? round($average, 1) : null,
            'ratings'    => ReportFeedback::whereIn('BusOperationID', $ids)->whereNotNull('Rating')->count(),
            'reports'    => ReportFeedback::whereIn('BusOperationID', $ids)->where('ReportFeedbackType', '!=', 'Feedback')->count(),
        ];
    }

    /**
     * Plain array for one trip (table, modal, print and Excel).
     */
    private function tripRow(BusOperation $operation, bool $withContact = false): array
    {
        $schedule = $operation->schedule;

        $stops = $schedule
            ? $schedule->busRoutes
                ->sortBy('RouteSequence')
                ->map(fn ($busRoute) => $busRoute->route?->RouteName)
                ->filter()
                ->values()
                ->all()
            : [];

        $feedbacks = $operation->reportFeedbacks;
        $ratings   = $feedbacks->whereNotNull('Rating');
        $issues    = $feedbacks->where('ReportFeedbackType', '!=', 'Feedback');

        $students = $operation->busCheckIns
            ->sortBy('CheckInTime')
            ->values()
            ->map(function ($checkIn, $index) use ($feedbacks, $withContact) {
                $rated = $feedbacks
                    ->where('UserID', $checkIn->UserID)
                    ->whereNotNull('Rating')
                    ->first();

                $student = [
                    'no'      => $index + 1,
                    'name'    => $checkIn->user?->UserName ?? 'Unknown user',
                    'matric'  => $checkIn->user?->UserMatricNo ?? '-',
                    'time'    => $checkIn->CheckInTime?->format('h:i A') ?? '-',
                    'status'  => $checkIn->CheckInStatus,
                    'rating'  => $rated?->Rating,
                    'comment' => $rated?->Description,
                ];

                if ($withContact) {
                    $student['contact'] = $checkIn->user?->UserContact ?? '-';
                }

                return $student;
            })
            ->all();

        $row = [
            'id'             => $operation->OperationID,
            'date'           => $operation->StartTime?->format('D, d M Y') ?? '-',
            'date_plain'     => $operation->StartTime?->format('Y-m-d') ?? '-',
            'started'        => $operation->StartTime?->format('h:i A') ?? '-',
            'ended'          => $operation->EndTime?->format('h:i A'),
            'duration'       => ($operation->StartTime && $operation->EndTime)
                ? $operation->StartTime->diffInMinutes($operation->EndTime) . ' min'
                : null,
            'status'         => $operation->OperationStatus,
            'status_label'   => self::STATUS_LABELS[$operation->OperationStatus] ?? $operation->OperationStatus,
            'status_class'   => match ($operation->OperationStatus) {
                'Active'    => 'rf-status-running',
                'Completed' => 'rf-status-completed',
                default     => 'rf-status-other',
            },
            'schedule'       => $this->scheduleLabel($schedule),
            'plate'          => $operation->bus?->BusPlateNo ?? 'Not recorded',
            'capacity'       => $operation->bus?->Capacity,
            'driver'         => $operation->driver?->UserName ?? 'Not recorded',
            'stops'          => $stops,
            'route_short'    => $this->shortRoute($stops),
            'students_count' => count($students),
            'checked_out'    => collect($students)->where('status', 'Checked Out')->count(),
            'rating_avg'     => $ratings->count() ? round($ratings->avg('Rating'), 1) : null,
            'ratings_count'  => $ratings->count(),
            'reports_count'  => $issues->count(),
            'students'       => $students,
            'issues'         => $issues->map(fn ($report) => [
                'type'        => $report->ReportFeedbackType,
                'type_class'  => ReportFeedbackController::TYPE_CLASSES[$report->ReportFeedbackType] ?? 'rf-type-other',
                'student'     => $report->user?->UserName ?? 'Unknown user',
                'description' => $report->Description,
                'date'        => trim(
                    ($report->CreatedDate?->format('d M Y') ?? '') . ' '
                    . ($report->CreatedTime ? Carbon::parse($report->CreatedTime)->format('h:i A') : '')
                ),
            ])->values()->all(),
            'print_url'      => route('reports-feedback.trips.students.print', $operation->OperationID),
        ];

        if ($withContact) {
            $row['driver_contact'] = $operation->driver?->UserContact;
        }

        return $row;
    }

    /**
     * "A → B → C", or "A → B → … → Z" for long routes.
     */
    private function shortRoute(array $stops): string
    {
        if (count($stops) === 0) {
            return 'No stops recorded';
        }

        if (count($stops) <= 4) {
            return implode(' → ', $stops);
        }

        return $stops[0] . ' → ' . $stops[1] . ' → … → ' . end($stops);
    }

    /**
     * Schedule label used across the admin: "Monday 07:30-09:00".
     */
    private function scheduleLabel($schedule): string
    {
        if (!$schedule) {
            return 'Schedule removed';
        }

        return $schedule->Day . ' '
            . Carbon::parse($schedule->StartTime)->format('H:i') . '-'
            . Carbon::parse($schedule->EndTime)->format('H:i');
    }

    private function rangeLabel(array $f): string
    {
        if ($f['from']->isSameDay($f['to'])) {
            return $f['from']->format('l, d M Y');
        }

        return $f['from']->format('d M Y') . ' – ' . $f['to']->format('d M Y');
    }

    /**
     * Human-readable list of the active filters (print and Excel).
     */
    private function filterLabels(array $f): array
    {
        $labels = [];

        if ($f['bus']) {
            $labels[] = 'Bus: ' . (Bus::find($f['bus'])?->BusPlateNo ?? '#' . $f['bus']);
        }

        if ($f['driver']) {
            $labels[] = 'Driver: ' . (User::find($f['driver'])?->UserName ?? '#' . $f['driver']);
        }

        if ($f['status']) {
            $labels[] = 'Status: ' . (self::STATUS_LABELS[$f['status']] ?? $f['status']);
        }

        return $labels;
    }

    /**
     * Current filters as URL parameters (for print/export links).
     */
    private function queryParams(array $f): array
    {
        return array_filter([
            'date_from' => $f['from']->toDateString(),
            'date_to'   => $f['to']->toDateString(),
            'bus'       => $f['bus'],
            'driver'    => $f['driver'],
            'status'    => $f['status'],
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Quick date chips: Today, Yesterday, Last 7 days, This month.
     */
    private function quickRanges(array $f, array $params): array
    {
        $today = Carbon::today();

        $ranges = [
            'Today'       => [$today->copy(), $today->copy()],
            'Yesterday'   => [$today->copy()->subDay(), $today->copy()->subDay()],
            'Last 7 days' => [$today->copy()->subDays(6), $today->copy()],
            'This month'  => [$today->copy()->startOfMonth(), $today->copy()],
        ];

        $links = [];

        foreach ($ranges as $label => [$from, $to]) {
            $links[] = [
                'label'  => $label,
                'url'    => route('reports-feedback.trips', array_merge($params, [
                    'date_from' => $from->toDateString(),
                    'date_to'   => $to->toDateString(),
                ])),
                'active' => $f['from']->isSameDay($from) && $f['to']->isSameDay($to),
            ];
        }

        return $links;
    }

    /**
     * Header row + data rows with bold header, frozen header and auto width.
     */
    private function fillSheet(Worksheet $sheet, array $headers, array $rows): void
    {
        $sheet->fromArray($headers, null, 'A1');

        if (!empty($rows)) {
            $sheet->fromArray($rows, null, 'A2', true);
        }

        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $headerCell = 'A1:' . $lastColumn . '1';

        $sheet->getStyle($headerCell)->getFont()->setBold(true);
        $sheet->getStyle($headerCell)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('E5F7FA');

        $sheet->freezePane('A2');

        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
    }
}