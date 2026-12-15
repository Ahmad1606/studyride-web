<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, HasApiTokens, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'UserID';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'UserEmail',
        'UserName',
        'Password',
        'UserRole',
        'UserContact',
        'IsVerify',
        'AccountStatus',
        'UserMatricNo',
        'UserMatricCard',
    ];

    protected $hidden = [
        'Password',
    ];

    protected $casts = [
        'IsVerify' => 'boolean',
    ];

    /**
     * Tell Laravel which column contains the user's password.
     */
    public function getAuthPassword()
    {
        return $this->Password;
    }

    /**
     * Driver schedule assignments.
     */
    public function driverSchedules()
    {
        return $this->hasMany(
            DriverSchedule::class,
            'UserID',
            'UserID'
        );
    }

    /**
     * Bus check-ins made by this user.
     */
    public function busCheckIns()
    {
        return $this->hasMany(
            BusCheckIn::class,
            'UserID',
            'UserID'
        );
    }

    /**
     * Reports and feedback submitted by this user.
     */
    public function reportFeedbacks()
    {
        return $this->hasMany(
            ReportFeedback::class,
            'UserID',
            'UserID'
        );
    }

    /**
     * Trips this driver actually ran (assigned or covering).
     */
    public function drivenOperations()
    {
        return $this->hasMany(
            BusOperation::class,
            'UserID',
            'UserID'
        );
    }

        /**
     * The user fields sent to the mobile app (login, /api/user, profile, register).
     */
    public function toMobileArray(): array
    {
        return [
            'UserID' => $this->UserID,
            'UserEmail' => $this->UserEmail,
            'UserName' => $this->UserName,
            'UserRole' => $this->UserRole,
            'UserContact' => $this->UserContact,
            'IsVerify' => (bool) $this->IsVerify,
            'AccountStatus' => $this->AccountStatus ?? 'Active',
            'UserMatricNo' => $this->UserMatricNo,
            'UserMatricCard' => $this->UserMatricCard,
        ];
    }

    // ============================================================
    // RULES USED BY THE ADMIN PAGES (one place for each rule)
    // ============================================================

    /**
     * A driver who is running a trip right now.
     */
    public function isOnTrip(): bool
    {
        return $this->drivenOperations()
            ->where('OperationStatus', 'Active')
            ->exists();
    }

    /**
     * A student's rides (check-ins) and reports/feedback in the trip records.
     * Uses rides_count / reports_count when the list already loaded them
     * (withCount), so a table of students needs no extra query per row.
     */
    public function tripRecordCounts(): array
    {
        return [
            'rides' => (int) ($this->rides_count ?? $this->busCheckIns()->count()),
            'reports' => (int) ($this->reports_count ?? $this->reportFeedbacks()->count()),
        ];
    }

    /**
     * Only a student with no rides and no reports can be deleted.
     * Deleting would cascade to the trip records and change past reports.
     */
    public function canBeDeleted(): bool
    {
        if ($this->UserRole !== 'student') {
            return false;
        }

        $counts = $this->tripRecordCounts();

        return $counts['rides'] === 0 && $counts['reports'] === 0;
    }

    /**
     * False when the admin has deactivated the account.
     */
    public function isAccountActive(): bool
    {
        return strcasecmp((string) ($this->AccountStatus ?? 'Active'), 'Inactive') !== 0;
    }

}