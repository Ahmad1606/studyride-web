<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusCheckIn;
use App\Models\ReportFeedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ReportFeedbackController extends Controller
{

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
     * GET /api/report-feedback
     * The logged-in student's own reports and feedback, latest first.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->UserRole !== 'student') {
            return $this->forbidden();
        }

        $items = ReportFeedback::with([
                'busOperation.schedule', 'busOperation.bus',
                'busOperation.driver',
            ])
            ->where('UserID', $user->UserID)
            ->orderByDesc('CreatedDate')
            ->orderByDesc('CreatedTime')
            ->orderByDesc('ReportFeedbackID')
            ->get()
            ->map(fn (ReportFeedback $feedback) => $this->formatFeedback($feedback))
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Reports and feedback retrieved successfully.',
            'data' => $items,
        ]);
    }

    /**
     * GET /api/report-feedback/trips
     * The student's last 10 checked-in trips, so they can pick one to report on or rate.
     */
    public function trips(Request $request)
    {
        $user = $request->user();

        if ($user->UserRole !== 'student') {
            return $this->forbidden();
        }

        $ratedOperationIds = ReportFeedback::where('UserID', $user->UserID)
            ->whereNotNull('Rating')
            ->whereNotNull('BusOperationID')
            ->pluck('BusOperationID')
            ->map(fn ($id) => (int) $id)
            ->all();

        $trips = BusCheckIn::with([
                'operation.schedule', 'operation.bus',
                'operation.driver',
            ])
            ->where('UserID', $user->UserID)
            ->orderByDesc('CheckInTime')
            ->limit(10)
            ->get()
            ->filter(fn (BusCheckIn $checkIn) => $checkIn->operation !== null)
            ->map(function (BusCheckIn $checkIn) use ($ratedOperationIds) {
                $operation = $checkIn->operation;

                return array_merge(
                    [
                        'CheckInID' => $checkIn->CheckInID,
                        'OperationID' => $operation->OperationID,
                        'OperationStatus' => $operation->OperationStatus,
                        'TripDate' => $checkIn->CheckInTime
                            ? $checkIn->CheckInTime->format('Y-m-d')
                            : null,
                        'TripTime' => $checkIn->CheckInTime
                            ? $checkIn->CheckInTime->format('H:i')
                            : null,
                        'HasRated' => in_array((int) $operation->OperationID, $ratedOperationIds, true),
                    ],
                    $this->tripInfo($operation)
                );
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Trips retrieved successfully.',
            'data' => $trips,
        ]);
    }

    /**
     * POST /api/report-feedback
     * Body: ReportFeedbackType, Description, Rating (optional 1-5),
     *       CheckInID (optional), BusOperationID (optional)
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->UserRole !== 'student') {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'ReportFeedbackType' => ['required', 'string', Rule::in(self::TYPES)],
            'Description' => 'required|string|min:5|max:255',
            'Rating' => 'nullable|integer|min:1|max:5',
            'CheckInID' => 'nullable|integer',
            'BusOperationID' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $checkInId = $data['CheckInID'] ?? null;
        $operationId = $data['BusOperationID'] ?? null;

        if ($checkInId) {
            $checkIn = BusCheckIn::where('CheckInID', $checkInId)
                ->where('UserID', $user->UserID)
                ->first();

            if (! $checkIn) {
                return $this->error('The selected trip was not found in your check-ins.', 422);
            }

            if ($operationId && (int) $operationId !== (int) $checkIn->OperationID) {
                return $this->error('The selected check-in does not match the selected trip.', 422);
            }

            $operationId = $checkIn->OperationID;
        } elseif ($operationId) {
            $checkIn = BusCheckIn::where('OperationID', $operationId)
                ->where('UserID', $user->UserID)
                ->first();

            if (! $checkIn) {
                return $this->error('You can only report on a trip you checked in to.', 422);
            }

            $checkInId = $checkIn->CheckInID;
        }

        // Only feedback can carry a star rating; reports never do.
        $rating = $data['ReportFeedbackType'] === 'Feedback'
            ? ($data['Rating'] ?? null)
            : null;

        if ($rating !== null) {
            if (! $operationId) {
                return $this->error('Please select a trip to rate.', 422);
            }

            $alreadyRated = ReportFeedback::where('UserID', $user->UserID)
                ->where('BusOperationID', $operationId)
                ->whereNotNull('Rating')
                ->exists();

            if ($alreadyRated) {
                return $this->error('You have already rated this trip.', 409);
            }
        }

        $feedback = ReportFeedback::create([
            'ReportFeedbackType' => trim($data['ReportFeedbackType']),
            'Description' => trim($data['Description']),
            'Rating' => $rating,
            'UserID' => $user->UserID,
            'CheckInID' => $checkInId,
            'BusOperationID' => $operationId,
        ]);

        $feedback->load([
            'busOperation.schedule', 'busOperation.bus',
            'busOperation.driver',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Thank you! Your submission has been sent.',
            'data' => $this->formatFeedback($feedback),
        ], 201);
    }

    private function formatFeedback(ReportFeedback $feedback): array
    {
        $operation = $feedback->busOperation;

        return [
            'ReportFeedbackID' => $feedback->ReportFeedbackID,
            'ReportFeedbackType' => $feedback->ReportFeedbackType,
            'Description' => $feedback->Description,
            'Rating' => $feedback->Rating,
            'CreatedDate' => $feedback->CreatedDate
                ? $feedback->CreatedDate->format('Y-m-d')
                : null,
            'CreatedTime' => $feedback->CreatedTime
                ? substr((string) $feedback->CreatedTime, 0, 5)
                : null,
            'CheckInID' => $feedback->CheckInID,
            'BusOperationID' => $feedback->BusOperationID,
            'Trip' => $operation ? $this->tripInfo($operation) : null,
        ];
    }

    /**
     * Trip info from the trip itself (plan vs actual):
     * bus_operations.BusID / UserID, not the schedule's planned bus.
     */
    private function tripInfo($operation): array
    {
        $schedule = $operation->schedule;
        $bus = $operation->bus;

        // No driver name for students (privacy). Admin still sees who
        // drove: the report is linked to the trip (BusOperationID).
        return [
            'ScheduleName' => $schedule ? $schedule->ScheduleName : null,
            'BusPlateNo' => $bus ? $bus->BusPlateNo : null,
        ];
    }

    private function forbidden()
    {
        return $this->error('Only students can access reports and feedback.', 403);
    }

    private function error(string $message, int $status)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
        ], $status);
    }
}
