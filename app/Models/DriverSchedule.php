<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DriverSchedule extends Model
{
    protected $table = 'driver_schedules';

    protected $primaryKey = 'DriverScheduleID';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'ScheduleID',
        'UserID',
    ];

    /**
     * Driver schedule belongs to a user.
     */
    public function user()
    {
        return $this->belongsTo(
            User::class,
            'UserID',
            'UserID'
        );
    }

    /**
     * Driver schedule belongs to a bus schedule.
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
     * A driver schedule can have many bus operations.
     */
    public function busOperations()
    {
        return $this->hasMany(
            BusOperation::class,
            'DriverScheduleID',
            'DriverScheduleID'
        );
    }
}