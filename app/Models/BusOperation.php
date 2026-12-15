<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusOperation extends Model
{
    protected $table = 'bus_operations';

    protected $primaryKey = 'OperationID';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'StartTime',
        'EndTime',
        'Time',
        'Heading',
        'Stop',
        'Latitude',
        'Longitude',
        'OperationStatus',
        'ScheduleID',
        'DriverScheduleID',
        'UserID',
        'BusID',
        'BusRouteID',
    ];

    protected $casts = [
        'StartTime' => 'datetime',
        'EndTime' => 'datetime',
        'Time' => 'datetime',
        'Heading' => 'decimal:2',
        'Latitude' => 'decimal:7',
        'Longitude' => 'decimal:7',
    ];

    /**
     * Operation belongs to a schedule (the plan).
     */
    public function schedule()
    {
        return $this->belongsTo(
            BusSchedule::class,
            'ScheduleID',
            'ScheduleID'
        );
    }

    /**
     * Driver assignment used for this trip.
     * Null when the driver was not assigned to the schedule (covering).
     */
    public function driverSchedule()
    {
        return $this->belongsTo(
            DriverSchedule::class,
            'DriverScheduleID',
            'DriverScheduleID'
        );
    }

    /**
     * The driver who actually ran this trip.
     */
    public function driver()
    {
        return $this->belongsTo(
            User::class,
            'UserID',
            'UserID'
        );
    }

    /**
     * The bus actually used for this trip.
     */
    public function bus()
    {
        return $this->belongsTo(
            Bus::class,
            'BusID',
            'BusID'
        );
    }

    /**
     * Operation belongs to a bus route (current stop).
     */
    public function busRoute()
    {
        return $this->belongsTo(
            BusRoute::class,
            'BusRouteID',
            'BusRouteID'
        );
    }

    /**
     * Operation can have many passenger check-ins.
     */
    public function busCheckIns()
    {
        return $this->hasMany(
            BusCheckIn::class,
            'OperationID',
            'OperationID'
        );
    }

    /**
     * Operation can have many reports/feedback.
     */
    public function reportFeedbacks()
    {
        return $this->hasMany(
            ReportFeedback::class,
            'BusOperationID',
            'OperationID'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query scopes (used by the Dashboard; Trip Reports can switch later)
    |--------------------------------------------------------------------------
    */

    // Trips that are running right now.
    public function scopeRunning($query)
    {
        return $query->where('OperationStatus', 'Active');
    }

    /**
     * Minutes this running trip is past its schedule's end time, or null
     * (not running, not late yet, or no schedule to compare with).
     * A trip started after the schedule's end (driver started late) is
     * given the schedule's normal length from its own start.
     */
    public function minutesOverdue($now = null): ?int
    {
        if ($this->OperationStatus !== 'Active' || ! $this->StartTime) {
            return null;
        }

        $schedule = $this->schedule;

        if (! $schedule || ! $schedule->StartTime || ! $schedule->EndTime) {
            return null;
        }

        $now = $now ?? now();

        $start = $this->StartTime->copy()->setTimeFromTimeString($schedule->StartTime->format('H:i'));
        $end = $this->StartTime->copy()->setTimeFromTimeString($schedule->EndTime->format('H:i'));

        // Schedule that ends after midnight.
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        // Started after the planned end: allow the normal trip length.
        if ($this->StartTime->greaterThan($end)) {
            $end = $this->StartTime->copy()->addMinutes($start->diffInMinutes($end));
        }

        $minutes = $end->diffInMinutes($now, false);

        return $minutes > 0 ? (int) $minutes : null;
    }

    // Trips whose StartTime date is between $from and $to (Y-m-d, inclusive).
    public function scopeStartedBetween($query, $from, $to)
    {
        return $query->whereDate('StartTime', '>=', $from)
                     ->whereDate('StartTime', '<=', $to);
    }
}