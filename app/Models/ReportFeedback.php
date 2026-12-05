<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportFeedback extends Model
{
    protected $table = 'report_feedback';

    protected $primaryKey = 'ReportFeedbackID';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'Description',
        'ReportFeedbackType',
        'Rating',
        'CreatedTime',
        'CreatedDate',
        'UserID',
        'CheckInID',
        'BusOperationID',
    ];

    protected $casts = [
        'Rating' => 'integer',
        'CreatedDate' => 'date:Y-m-d',
    ];

    /**
     * CreatedDate / CreatedTime are NOT NULL with no default,
     * so they are always filled when a record is created.
     */
    protected static function booted(): void
    {
        static::creating(function (ReportFeedback $feedback) {
            if (empty($feedback->CreatedDate)) {
                $feedback->CreatedDate = now()->toDateString();
            }

            if (empty($feedback->CreatedTime)) {
                $feedback->CreatedTime = now()->format('H:i:s');
            }
        });
    }

    /**
     * Report/feedback belongs to the user who submitted it.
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
     * Report/feedback may belong to a check-in.
     */
    public function checkIn()
    {
        return $this->belongsTo(
            BusCheckIn::class,
            'CheckInID',
            'CheckInID'
        );
    }

    /**
     * Report/feedback may belong to a bus operation.
     */
    public function busOperation()
    {
        return $this->belongsTo(
            BusOperation::class,
            'BusOperationID',
            'OperationID'
        );
    }
}