<?php

namespace App\Http\Controllers;

use App\Models\BusCheckIn;
use App\Models\BusOperation;
use Illuminate\Support\Facades\DB;

/**
 * Admin actions on a running trip (bus_operations).
 */
class TripController extends Controller
{
    /**
     * POST /trips/{operation}/end
     *
     * Ends a trip the driver forgot to complete. Same result as the
     * driver's Complete Trip: EndTime = now, Completed, and every student
     * still on board is checked out. The driver's app stops sharing GPS
     * on its next update (the trip is no longer active).
     */
    public function end($operation)
    {
        $trip = BusOperation::with(['bus', 'schedule'])->find($operation);

        if (! $trip) {
            return back()->with('error', 'Trip not found.');
        }

        $label = ($trip->bus?->BusPlateNo ?? 'Unknown bus') . ' · ' . $this->scheduleLabel($trip);

        if ($trip->OperationStatus !== 'Active') {
            return back()->with('warning', 'Trip ' . $label . ' has already ended.');
        }

        $checkedOut = DB::transaction(function () use ($trip) {
            $trip->update([
                'EndTime' => now(),
                'OperationStatus' => 'Completed',
            ]);

            return BusCheckIn::where('OperationID', $trip->OperationID)
                ->where('CheckInStatus', 'Checked In')
                ->update(['CheckInStatus' => 'Checked Out']);
        });

        $message = 'Trip ' . $label . ' has been ended.';

        if ($checkedOut > 0) {
            $message .= ' ' . $checkedOut . ' student(s) still on board were checked out.';
        }

        return back()->with('success', $message);
    }

    // "Monday 07:15-07:45"
    private function scheduleLabel(BusOperation $trip): string
    {
        $schedule = $trip->schedule;

        if (! $schedule) {
            return 'Unknown schedule';
        }

        return $schedule->Day . ' '
            . ($schedule->StartTime?->format('H:i') ?? '--:--') . '-'
            . ($schedule->EndTime?->format('H:i') ?? '--:--');
    }
}