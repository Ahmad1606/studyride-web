<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusCheckIn extends Model
{
    protected $table = 'bus_check_ins';

    protected $primaryKey = 'CheckInID';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'CheckInStatus',
        'CheckInTime',
        'UserID',
        'OperationID',
    ];

    protected $casts = [
        'CheckInTime' => 'datetime',
    ];

    /**
     * Check-in belongs to a user.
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
     * Check-in belongs to a bus operation.
     */
    public function operation()
    {
        return $this->belongsTo(
            BusOperation::class,
            'OperationID',
            'OperationID'
        );
    }

    /**
     * Check-in can have reports/feedback.
     */
    public function reportFeedbacks()
    {
        return $this->hasMany(
            ReportFeedback::class,
            'CheckInID',
            'CheckInID'
        );
    }
}