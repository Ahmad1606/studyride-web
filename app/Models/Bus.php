<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bus extends Model
{
    protected $table = 'buses';

    protected $primaryKey = 'BusID';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'BusPlateNo',
        'BusCampusLocation',
        'Capacity',
        'BusStatus',
        'BusNote',
    ];

    protected $casts = [
        'Capacity' => 'integer',
    ];

    /**
     * Schedules that plan to use this bus.
     */
    public function schedules()
    {
        return $this->hasMany(
            BusSchedule::class,
            'BusID',
            'BusID'
        );
    }

    /**
     * Trips that actually used this bus.
     */
    public function busOperations()
    {
        return $this->hasMany(
            BusOperation::class,
            'BusID',
            'BusID'
        );
    }

    /**
     * Trips running on this bus right now.
     */
    public function activeOperations()
    {
        return $this->hasMany(
            BusOperation::class,
            'BusID',
            'BusID'
        )->where('OperationStatus', 'Active');
    }
}