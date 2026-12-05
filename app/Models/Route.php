<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Route extends Model
{
    protected $table = 'routes';

    protected $primaryKey = 'RouteID';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'RouteName',
        'Latitude',
        'Longitude',
    ];

    protected $casts = [
        'Latitude' => 'decimal:7',
        'Longitude' => 'decimal:7',
    ];

    /**
     * A route can be used in many bus route records.
     */
    public function busRoutes()
    {
        return $this->hasMany(
            BusRoute::class,
            'RouteID',
            'RouteID'
        );
    }
}