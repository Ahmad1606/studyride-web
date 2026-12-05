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
}