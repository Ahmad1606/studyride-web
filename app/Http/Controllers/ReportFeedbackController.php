<?php

namespace App\Http\Controllers;

use App\Models\ReportFeedback;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportFeedbackController extends Controller
{
    /**
     * Types sent by the mobile app (same list as Api\ReportFeedbackController::TYPES).
     * "Feedback" = rating/comment, the others are issue reports.
     */
    public const TYPES = [
        'Feedback',
        'Bus Delay',
        'Driver Behaviour',
        'Bus Condition',
        'Overcrowding',
        'App Issue',
        'Other',
    ];

    /**
     * Badge colour class for each type.
     */
    public const TYPE_CLASSES = [
        'Feedback'         => 'rf-type-feedback',
        'Bus Delay'        => 'rf-type-delay',
        'Driver Behaviour' => 'rf-type-driver',
        'Bus Condition'    => 'rf-type-condition',
        'Overcrowding'     => 'rf-type-crowd',
        'App Issue'        => 'rf-type-app',
        'Other'            => 'rf-type-other',
    ];

    private const FILTERS = ['all', 'feedback', 'report', 'today', 'rated'];

    /**
     * Feedback & Reports tab: summary cards, search, filters and table.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search'    => 'nullable|string|max:100',
            'filter'    => 'nullable|in:' . implode(',', self::FILTERS),
            'type'      => 'nullable|string|max:50',
            'rating'    => 'nullable|integer|between:1,5',
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date',
        ]);

        $search   = trim((string) $request->input('search', ''));
        $filter   = $request->input('filter', 'all');
        $type     = $request->input('type');
        $rating   = $request->input('rating');
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        // The trip shows the ACTUAL bus and driver (bus_operations.BusID / UserID)
        $query = ReportFeedback::with([
            'user',
            'checkIn',
            'busOperation.schedule',
            'busOperation.bus',
            'busOperation.driver',
        ]);

        // Search: description, type, student, bus plate (spaces ignored), driver
        if ($search !== '') {
            $plain = str_replace(' ', '', $search);

            $query->where(function ($q) use ($search, $plain) {
                $q->where('Description', 'like', '%' . $search . '%')
                    ->orWhere('ReportFeedbackType', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('UserName', 'like', '%' . $search . '%')
                            ->orWhere('UserEmail', 'like', '%' . $search . '%')
                            ->orWhere('UserMatricNo', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('busOperation.bus', function ($busQuery) use ($plain) {
                        $busQuery->whereRaw("REPLACE(BusPlateNo, ' ', '') LIKE ?", ['%' . $plain . '%']);
                    })
                    ->orWhereHas('busOperation.driver', function ($driverQuery) use ($search) {
                        $driverQuery->where('UserName', 'like', '%' . $search . '%');
                    });
            });
        }

        // Summary card filter
        if ($filter === 'feedback') {
            $query->where('ReportFeedbackType', 'Feedback');
        } elseif ($filter === 'report') {
            $query->where('ReportFeedbackType', '!=', 'Feedback');
        } elseif ($filter === 'today') {
            $query->whereDate('CreatedDate', Carbon::today()->toDateString());
        } elseif ($filter === 'rated') {
            $query->whereNotNull('Rating');
        }

        if (!empty($type)) {
            $query->where('ReportFeedbackType', $type);
        }

        if (!empty($rating)) {
            $query->where('Rating', (int) $rating);
        }

        if (!empty($dateFrom)) {
            $query->whereDate('CreatedDate', '>=', $dateFrom);
        }

        if (!empty($dateTo)) {
            $query->whereDate('CreatedDate', '<=', $dateTo);
        }

        $reports = $query
            ->orderByDesc('CreatedDate')
            ->orderByDesc('CreatedTime')
            ->orderByDesc('ReportFeedbackID')
            ->paginate(15)
            ->withQueryString();

        // Rows for the table and the details modal (one modal filled by JS)
        $rows = $reports->getCollection()
            ->map(fn (ReportFeedback $report) => $this->reportRow($report))
            ->values();

        $reportData = $rows->keyBy('id');

        // Known types first, plus any older values found in the data
        $types = collect(self::TYPES)
            ->merge(ReportFeedback::query()->distinct()->pluck('ReportFeedbackType'))
            ->filter()
            ->unique()
            ->values();

        $cards = $this->summaryCards($request, $filter);

        $hasFilters = $search !== '' || $filter !== 'all' || $type || $rating || $dateFrom || $dateTo;

        return view('admin.reports-feedback.index', compact(
            'reports',
            'rows',
            'reportData',
            'types',
            'cards',
            'search',
            'filter',
            'type',
            'rating',
            'dateFrom',
            'dateTo',
            'hasFilters'
        ));
    }

    /**
     * Delete a report/feedback record.
     */
    public function destroy($id)
    {
        $report = ReportFeedback::findOrFail($id);

        $report->delete();

        return redirect()
            ->back()
            ->with('success', 'Report/feedback record deleted successfully.');
    }

    /**
     * Summary cards that also work as filter links.
     */
    private function summaryCards(Request $request, string $active): array
    {
        $today       = Carbon::today();
        $average     = ReportFeedback::whereNotNull('Rating')->avg('Rating');
        $ratingCount = ReportFeedback::whereNotNull('Rating')->count();

        $definitions = [
            'all' => [
                'Total Submissions', 'bi-chat-left-text', 'rf-icon-cyan',
                number_format(ReportFeedback::count()), 'All time',
            ],
            'feedback' => [
                'Feedback', 'bi-hand-thumbs-up', 'rf-icon-green',
                number_format(ReportFeedback::where('ReportFeedbackType', 'Feedback')->count()), 'Ratings and comments',
            ],
            'report' => [
                'Issue Reports', 'bi-exclamation-triangle', 'rf-icon-amber',
                number_format(ReportFeedback::where('ReportFeedbackType', '!=', 'Feedback')->count()), 'Delay, driver, bus, app',
            ],
            'today' => [
                'Submitted Today', 'bi-calendar-event', 'rf-icon-blue',
                number_format(ReportFeedback::whereDate('CreatedDate', $today->toDateString())->count()), $today->format('d M Y'),
            ],
            'rated' => [
                'Average Rating', 'bi-star-fill', 'rf-icon-orange',
                $average !== null ? number_format($average, 1) : '-', $ratingCount . ' ' . Str::plural('rating', $ratingCount),
            ],
        ];

        $base  = $request->except(['page', 'filter']);
        $cards = [];

        foreach ($definitions as $key => [$label, $icon, $class, $value, $sub]) {
            $params = $key === 'all' ? $base : array_merge($base, ['filter' => $key]);

            $cards[] = [
                'key'    => $key,
                'label'  => $label,
                'icon'   => $icon,
                'class'  => $class,
                'value'  => $value,
                'sub'    => $sub,
                'url'    => route('reports-feedback.index', array_filter($params, fn ($v) => $v !== null && $v !== '')),
                'active' => $active === $key,
            ];
        }

        return $cards;
    }

    /**
     * Plain array for one submission (table row + modal JSON).
     */
    private function reportRow(ReportFeedback $report): array
    {
        $operation = $report->busOperation;
        $user      = $report->user;
        $checkIn   = $report->checkIn;

        $trip = null;

        if ($operation) {
            $trip = [
                'id'       => $operation->OperationID,
                'schedule' => $this->scheduleLabel($operation->schedule),
                'plate'    => $operation->bus?->BusPlateNo ?? 'Not recorded',
                'driver'   => $operation->driver?->UserName ?? 'Not recorded',
                'date'     => $operation->StartTime?->format('d M Y'),
                'started'  => $operation->StartTime?->format('h:i A') ?? '-',
                'ended'    => $operation->EndTime?->format('h:i A'),
                'status'   => $operation->OperationStatus === 'Active' ? 'Running' : $operation->OperationStatus,
                'url'      => $operation->StartTime
                    ? route('reports-feedback.trips', [
                        'date_from' => $operation->StartTime->toDateString(),
                        'date_to'   => $operation->StartTime->toDateString(),
                    ])
                    : null,
            ];
        }

        return [
            'id'           => $report->ReportFeedbackID,
            'type'         => $report->ReportFeedbackType,
            'type_class'   => self::TYPE_CLASSES[$report->ReportFeedbackType] ?? 'rf-type-other',
            'is_feedback'  => $report->ReportFeedbackType === 'Feedback',
            'description'  => $report->Description,
            'short'        => Str::limit($report->Description, 70),
            'rating'       => $report->Rating,
            'date'         => $report->CreatedDate?->format('d M Y') ?? '-',
            'time'         => $report->CreatedTime ? Carbon::parse($report->CreatedTime)->format('h:i A') : '',
            'user'         => $user ? [
                'name'    => $user->UserName,
                'email'   => $user->UserEmail,
                'matric'  => $user->UserMatricNo,
                'contact' => $user->UserContact,
            ] : null,
            'trip'         => $trip,
            'check_in'     => $checkIn ? [
                'status' => $checkIn->CheckInStatus,
                'time'   => $checkIn->CheckInTime?->format('d M Y, h:i A'),
            ] : null,
            'delete_url'   => route('reports-feedback.destroy', $report->ReportFeedbackID),
            'delete_label' => $report->ReportFeedbackType . ' from ' . ($user?->UserName ?? 'unknown user'),
        ];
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
}