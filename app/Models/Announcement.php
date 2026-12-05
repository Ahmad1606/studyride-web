<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Announcement extends Model
{
    protected $table = 'announcements';

    protected $primaryKey = 'AnnouncementID';

    public $incrementing = true;

    protected $keyType = 'int';

    public const CATEGORIES = [
        'General',
        'Service Update',
        'Schedule Change',
        'Route Change',
        'Emergency',
    ];

    public const PRIORITIES = ['Normal', 'Important', 'Urgent'];

    public const AUDIENCES = [
        'all'        => 'Everyone',
        'student'    => 'Students',
        'bus_driver' => 'Bus Drivers',
    ];

    /**
     * Automatic announcements.
     * hours   = default expiry (null = stays until the opposite action ends it)
     * replace = end older live notices of this trigger for the same bus / schedule / driver
     * clears  = other triggers that are ended at the same time
     */
    public const TRIGGERS = [
        'bus_inactive'      => ['label' => 'Bus not in service',  'hours' => null, 'replace' => true,  'clears' => ['bus_active']],
        'bus_active'        => ['label' => 'Bus back in service', 'hours' => 24,   'replace' => true,  'clears' => []],
        'schedule_inactive' => ['label' => 'Trip cancelled',      'hours' => null, 'replace' => true,  'clears' => ['schedule_active']],
        'schedule_active'   => ['label' => 'Trip running again',  'hours' => 72,   'replace' => true,  'clears' => []],
        'route_changed'     => ['label' => 'Route changed',       'hours' => 168,  'replace' => true,  'clears' => []],
        'driver_assigned'   => ['label' => 'Driver assigned',     'hours' => 168,  'replace' => false, 'clears' => []],
        'driver_removed'    => ['label' => 'Driver removed',      'hours' => 168,  'replace' => false, 'clears' => []],
    ];

    protected $fillable = [
        'Title',
        'Message',
        'Category',
        'Priority',
        'Audience',
        'TargetUserID',
        'Source',
        'TriggerKey',
        'Status',
        'PublishAt',
        'ExpireAt',
        'BusID',
        'ScheduleID',
        'CreatedBy',
    ];

    protected $casts = [
        'PublishAt'    => 'datetime',
        'ExpireAt'     => 'datetime',
        'TargetUserID' => 'integer',
        'BusID'        => 'integer',
        'ScheduleID'   => 'integer',
        'CreatedBy'    => 'integer',
    ];


    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'TargetUserID', 'UserID');
    }

    public function bus()
    {
        return $this->belongsTo(Bus::class, 'BusID', 'BusID');
    }

    public function schedule()
    {
        return $this->belongsTo(BusSchedule::class, 'ScheduleID', 'ScheduleID');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'CreatedBy', 'UserID');
    }


    /*
    |--------------------------------------------------------------------------
    | SCOPES (states are worked out from the time, no scheduler needed)
    |--------------------------------------------------------------------------
    */

    public function scopeLive($query)
    {
        $now = now();

        return $query->where('Status', 'Published')
            ->where(fn ($q) => $q->whereNull('PublishAt')->orWhere('PublishAt', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ExpireAt')->orWhere('ExpireAt', '>', $now));
    }

    public function scopeScheduled($query)
    {
        $now = now();

        return $query->where('Status', 'Published')
            ->where('PublishAt', '>', $now)
            ->where(fn ($q) => $q->whereNull('ExpireAt')->orWhere('ExpireAt', '>', $now));
    }

    public function scopeExpired($query)
    {
        return $query->where('Status', 'Published')
            ->whereNotNull('ExpireAt')
            ->where('ExpireAt', '<=', now());
    }

    public function scopeDrafts($query)
    {
        return $query->where('Status', 'Draft');
    }

    /**
     * What one mobile user should see (used later by the API).
     */
    public function scopeForUser($query, User $user)
    {
        return $query->live()
            ->where(fn ($q) => $q->where('Audience', 'all')->orWhere('Audience', $user->UserRole))
            ->where(fn ($q) => $q->whereNull('TargetUserID')->orWhere('TargetUserID', $user->UserID));
    }


    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Draft | Scheduled | Live | Expired
     */
    public function state(): string
    {
        if ($this->Status !== 'Published') {
            return 'Draft';
        }

        if ($this->ExpireAt && $this->ExpireAt->lte(now())) {
            return 'Expired';
        }

        if ($this->PublishAt && $this->PublishAt->gt(now())) {
            return 'Scheduled';
        }

        return 'Live';
    }

    /**
     * Post an automatic announcement (published now).
     * Never breaks the admin action that called it: errors are logged and null is returned.
     */
    public static function auto(string $trigger, array $data): ?self
    {
        $config = self::TRIGGERS[$trigger] ?? null;

        if (! $config) {
            return null;
        }

        try {
            if ($config['replace']) {
                $match = array_filter(
                    Arr::only($data, ['BusID', 'ScheduleID', 'TargetUserID']),
                    fn ($value) => $value !== null
                );

                if ($match) {
                    self::expireAuto(array_merge([$trigger], $config['clears']), $match);
                }
            }

            return self::create(array_merge(
                [
                    'Category' => 'General',
                    'Priority' => 'Normal',
                    'Audience' => 'all',
                ],
                $data,
                [
                    'Title'      => Str::limit($data['Title'] ?? 'Announcement', 117),
                    'Message'    => Str::limit($data['Message'] ?? '', 997),
                    'Source'     => 'Automatic',
                    'TriggerKey' => $trigger,
                    'Status'     => 'Published',
                    'PublishAt'  => now(),
                    'ExpireAt'   => $config['hours'] ? now()->addHours($config['hours']) : null,
                    'CreatedBy'  => null,
                ]
            ));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * End live automatic notices (ExpireAt = now). Returns how many were ended.
     */
    public static function expireAuto(array $triggers, array $match): int
    {
        if (! $match) {
            return 0;
        }

        try {
            return self::live()
                ->where('Source', 'Automatic')
                ->whereIn('TriggerKey', $triggers)
                ->where($match)
                ->update(['ExpireAt' => now()]);
        } catch (\Throwable $e) {
            report($e);

            return 0;
        }
    }

    /**
     * "Depo UMPSA Pekan → FKOM → PAP" for a schedule.
     */
    public static function routeText(int $scheduleId): string
    {
        return DB::table('bus_routes')
            ->join('routes', 'routes.RouteID', '=', 'bus_routes.RouteID')
            ->where('bus_routes.ScheduleID', $scheduleId)
            ->orderBy('bus_routes.RouteSequence')
            ->orderBy('bus_routes.BusRouteID')
            ->pluck('routes.RouteName')
            ->implode(' → ');
    }
}