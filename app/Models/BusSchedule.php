<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusSchedule extends Model
{
    protected $table = 'bus_schedules';

    protected $primaryKey = 'ScheduleID';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'ScheduleName',
        'Day',
        'StartTime',
        'EndTime',
        'Status',
        'BusID',
    ];

    protected $casts = [
        'StartTime' => 'datetime:H:i',
        'EndTime' => 'datetime:H:i',
    ];

    /**
     * Planned bus (optional). Null = no fixed bus, driver selects at start.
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
     * Schedule can have many driver assignments.
     */
    public function driverSchedules()
    {
        return $this->hasMany(
            DriverSchedule::class,
            'ScheduleID',
            'ScheduleID'
        );
    }

    /**
     * Schedule can have many routes (ordered stops).
     */
    public function busRoutes()
    {
        return $this->hasMany(
            BusRoute::class,
            'ScheduleID',
            'ScheduleID'
        );
    }

    /**
     * Schedule can have many bus operations (actual trips).
     */
    public function busOperations()
    {
        return $this->hasMany(
            BusOperation::class,
            'ScheduleID',
            'ScheduleID'
        );
    }

    /**
     * Trips running on this schedule right now.
     */
    public function activeOperations()
    {
        return $this->hasMany(
            BusOperation::class,
            'ScheduleID',
            'ScheduleID'
        )->where('OperationStatus', 'Active');
    }
}