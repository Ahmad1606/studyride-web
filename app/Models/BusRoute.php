<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusRoute extends Model
{
    protected $table = 'bus_routes';

    protected $primaryKey = 'BusRouteID';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'RouteSequence',
        'ScheduleID',
        'RouteID',
    ];

    protected $casts = [
        'RouteSequence' => 'integer',
    ];

    /**
     * Bus route belongs to a schedule.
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
     * Bus route belongs to a route/location.
     */
    public function route()
    {
        return $this->belongsTo(
            Route::class,
            'RouteID',
            'RouteID'
        );
    }

    /**
     * A bus route can have many operations.
     */
    public function busOperations()
    {
        return $this->hasMany(
            BusOperation::class,
            'BusRouteID',
            'BusRouteID'
        );
    }
}