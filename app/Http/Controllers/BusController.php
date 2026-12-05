<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\BusCheckIn;
use App\Models\Announcement;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BusController extends Controller
{
    /**
     * Stored values of BusStatus.
     * Active   = In Service (can be used for shuttle trips)
     * Inactive = Not in Service (registered only)
     */
    private const STATUSES = ['Active', 'Inactive'];

    /**
     * Campus options for the dropdown.
     */
    private const CAMPUSES = ['UMPSA Pekan', 'UMPSA Paya Besar'];

    /**
     * Status filter values used in the URL.
     */
    private const FILTERS = ['in-service', 'not-in-service', 'on-trip'];


    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        if (! in_array($status, self::FILTERS, true)) {
            $status = null;
        }

        $buses = Bus::query()

            // Search: plate (spaces ignored) or campus
            ->when($search !== '', function ($query) use ($search) {

                $plain = str_replace(' ', '', strtoupper($search));

                $query->where(function ($query) use ($search, $plain) {
                    $query->whereRaw(
                            "REPLACE(UPPER(BusPlateNo), ' ', '') LIKE ?",
                            ['%' . $plain . '%']
                        )
                        ->orWhere('BusCampusLocation', 'like', '%' . $search . '%');
                });
            })

            // Status filter
            ->when($status === 'in-service', function ($query) {
                $query->where('BusStatus', 'Active');
            })
            ->when($status === 'not-in-service', function ($query) {
                $query->where('BusStatus', '!=', 'Active');
            })
            ->when($status === 'on-trip', function ($query) {
                $query->whereHas('activeOperations');
            })

            // Data for the table and the details modal
            ->with([
                'schedules' => function ($query) {
                    $query->select(
                            'ScheduleID',
                            'ScheduleName',
                            'Day',
                            'StartTime',
                            'EndTime',
                            'Status',
                            'BusID'
                        )
                        ->orderByRaw(
                            "FIELD(LOWER(LEFT(Day, 3)), 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun')"
                        )
                        ->orderBy('StartTime');
                },

                'activeOperations' => function ($query) {
                    $query->with([
                            'schedule:ScheduleID,ScheduleName',
                            'driver:UserID,UserName',
                        ])
                        ->withCount([
                            'busCheckIns as passengers_count' => function ($query) {
                                $query->where('CheckInStatus', 'Checked In');
                            },
                        ]);
                },
            ])

            ->withCount([
                'schedules',

                'schedules as active_schedules_count' => function ($query) {
                    $query->where('Status', 'Active');
                },

                'busOperations as trips_count',
            ])

            ->withMax('busOperations as last_trip_at', 'StartTime')

            ->orderBy('BusPlateNo', 'asc')
            ->paginate(10)
            ->withQueryString();


        $summary = [
            'total'        => Bus::count(),
            'inService'    => Bus::where('BusStatus', 'Active')->count(),
            'notInService' => Bus::where('BusStatus', '!=', 'Active')->count(),
            'onTrip'       => Bus::has('activeOperations')->count(),
        ];

        $campuses = self::CAMPUSES;

        return view('admin.buses.index', compact(
            'buses',
            'search',
            'status',
            'summary',
            'campuses'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        // "  pah   1234 " -> "PAH 1234"
        $request->merge([
            'BusPlateNo' => $this->normalisePlate($request->input('BusPlateNo')),
        ]);

        $validated = $request->validateWithBag(
            'addBus',
            [
                'BusPlateNo' => [
                    'required',
                    'string',
                    'max:20',
                    'regex:/^[A-Z0-9 ]+$/',
                    function ($attribute, $value, $fail) {
                        if ($this->plateTaken($value)) {
                            $fail('This plate number is already registered.');
                        }
                    },
                ],

                'BusCampusLocation' => [
                    'required',
                    Rule::in(self::CAMPUSES),
                ],

                'Capacity' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:100',
                ],

                'BusStatus' => [
                    'required',
                    Rule::in(self::STATUSES),
                ],

                'BusNote' => [
                    'nullable',
                    'required_if:BusStatus,Inactive',
                    'string',
                    'max:255',
                ],
            ],
            [
                'BusPlateNo.regex'     => 'The plate number can only contain letters, numbers and spaces.',
                'BusCampusLocation.in' => 'Please choose a campus from the list.',
                'BusNote.required_if'  => 'Please write a reason for registering this bus as Not in Service.',
            ],
            [
                'BusPlateNo'        => 'plate number',
                'BusCampusLocation' => 'campus',
                'Capacity'          => 'capacity',
                'BusStatus'         => 'status',
                'BusNote'           => 'note',
            ]
        );

        if ($validated['BusStatus'] === 'Active') {
            $validated['BusNote'] = null;
        }

        $bus = Bus::create($validated);

        return redirect()
            ->route('buses.index')
            ->with('success', "{$bus->BusPlateNo} has been registered.");
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE
    | Plate number is fixed. Status is changed with the toggle.
    | Note can be edited while the bus is Not in Service.
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, $id)
    {
        $bus = Bus::findOrFail($id);

        $notInService = $bus->BusStatus !== 'Active';

        $validated = $request->validateWithBag(
            'editBus',
            [
                'BusCampusLocation' => [
                    'required',
                    Rule::in(self::CAMPUSES),
                ],

                'Capacity' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:100',
                ],

                'BusNote' => [
                    Rule::requiredIf($notInService),
                    'nullable',
                    'string',
                    'max:255',
                ],
            ],
            [
                'BusCampusLocation.in' => 'Please choose a campus from the list.',
                'BusNote.required'     => 'Please write a reason why this bus is Not in Service.',
            ],
            [
                'BusCampusLocation' => 'campus',
                'Capacity'          => 'capacity',
                'BusNote'           => 'note',
            ]
        );

        // Note only applies to Not in Service buses
        if (! $notInService) {
            unset($validated['BusNote']);
        }

        // Capacity cannot go below the students on board right now
        $onBoard = BusCheckIn::where('CheckInStatus', 'Checked In')
            ->whereHas('operation', function ($query) use ($bus) {
                $query->where('BusID', $bus->BusID)
                      ->where('OperationStatus', 'Active');
            })
            ->count();

        if ((int) $validated['Capacity'] < $onBoard) {
            return back()
                ->withInput()
                ->withErrors(
                    ['Capacity' => "This bus has {$onBoard} students on board right now. Capacity cannot be lower than that."],
                    'editBus'
                );
        }

        $bus->update($validated);

        return back()->with('success', "{$bus->BusPlateNo} has been updated.");
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVATE (In Service) - clears the note
    |--------------------------------------------------------------------------
    */

    public function activate($id)
    {
        $bus = Bus::findOrFail($id);

        if ($bus->BusStatus === 'Active') {
            return back()->with('error', "{$bus->BusPlateNo} is already In Service.");
        }

        $bus->update([
            'BusStatus' => 'Active',
            'BusNote'   => null,
        ]);

        $message = "{$bus->BusPlateNo} is now In Service and can be used for shuttle trips.";

        // End the "not in service" notice. Only then post a "back in service" one.
        $ended = Announcement::expireAuto(['bus_inactive'], ['BusID' => $bus->BusID]);

        if ($ended > 0) {
            $posted = Announcement::auto('bus_active', [
                'Title'    => "Bus {$bus->BusPlateNo} is back in service",
                'Message'  => "Bus {$bus->BusPlateNo} is back in service and running shuttle trips again.",
                'Category' => 'Service Update',
                'Priority' => 'Normal',
                'Audience' => 'all',
                'BusID'    => $bus->BusID,
            ]);

            $message .= $posted
                ? ' The "not in service" announcement was ended and a "back in service" announcement was posted.'
                : ' The "not in service" announcement was ended.';
        }

        return back()->with('success', $message);
    }


    /*
    |--------------------------------------------------------------------------
    | DEACTIVATE (Not in Service) - needs a note
    | Blocked while on a trip. Warns if it is still a planned bus.
    |--------------------------------------------------------------------------
    */

    public function deactivate(Request $request, $id)
    {
        $bus = Bus::withCount([
                'schedules as active_schedules_count' => function ($query) {
                    $query->where('Status', 'Active');
                },
            ])
            ->findOrFail($id);

        if ($bus->BusStatus !== 'Active') {
            return back()->with('error', "{$bus->BusPlateNo} is already Not in Service.");
        }

        $note = trim((string) $request->input('BusNote', ''));

        if ($note === '' || mb_strlen($note) > 255) {
            return back()->with(
                'error',
                "Please write a reason (up to 255 characters) when setting {$bus->BusPlateNo} to Not in Service."
            );
        }

        $trip = $bus->activeOperations()
            ->with([
                'schedule:ScheduleID,ScheduleName',
                'driver:UserID,UserName',
            ])
            ->first();

        if ($trip) {
            $scheduleName = $trip->schedule?->ScheduleName ?? 'a schedule';
            $driverName   = $trip->driver?->UserName ?? 'a driver';

            return back()->with(
                'error',
                "{$bus->BusPlateNo} is on a trip right now ({$scheduleName}, driven by {$driverName}). "
                . 'You can set it to Not in Service after the trip ends.'
            );
        }

        $bus->update([
            'BusStatus' => 'Inactive',
            'BusNote'   => $note,
        ]);

        $posted = Announcement::auto('bus_inactive', [
            'Title'    => "Bus {$bus->BusPlateNo} is not in service",
            'Message'  => "Bus {$bus->BusPlateNo} is temporarily not in service ({$note}). "
                . 'Other buses will keep running the shuttle trips, so check the bus plate before boarding.',
            'Category' => 'Service Update',
            'Priority' => 'Important',
            'Audience' => 'all',
            'BusID'    => $bus->BusID,
        ]);

        $message = "{$bus->BusPlateNo} is now Not in Service."
            . ($posted ? ' An announcement was posted to all users (see Announcements).' : '');

        $response = back()->with('success', $message);

        if ($bus->active_schedules_count > 0) {
            $response->with(
                'warning',
                "It is still the planned bus on {$bus->active_schedules_count} active schedule(s). "
                . 'Drivers will need to choose another bus when starting those trips, '
                . 'or you can change the planned bus in Manage Bus Schedule.'
            );
        }

        return $response;
    }


    /*
    |--------------------------------------------------------------------------
    | DESTROY
    | Blocked if any trip used this bus (keeps trip history and check-ins).
    | Its schedules are kept and become "no fixed bus" (SET NULL).
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $bus = Bus::withCount([
                'schedules',
                'busOperations as trips_count',
            ])
            ->findOrFail($id);

        $plate = $bus->BusPlateNo;

        if ($bus->trips_count > 0) {
            return redirect()
                ->route('buses.index')
                ->with(
                    'error',
                    "{$plate} has {$bus->trips_count} trip record(s), so it cannot be deleted. "
                    . 'Set it to Not in Service instead to keep the trip history.'
                );
        }

        try {

            $bus->delete();

        } catch (QueryException $e) {

            return redirect()
                ->route('buses.index')
                ->with('error', "{$plate} cannot be deleted because it is still used by another record.");
        }

        $message = "{$plate} has been deleted.";

        if ($bus->schedules_count > 0) {
            $message .= " {$bus->schedules_count} schedule(s) now have no planned bus.";
        }

        return redirect()
            ->route('buses.index')
            ->with('success', $message);
    }


    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * "  pah   1234 " -> "PAH 1234"
     */
    private function normalisePlate(?string $plate): string
    {
        $plate = strtoupper(trim((string) $plate));

        return preg_replace('/\s+/', ' ', $plate);
    }

    /**
     * Duplicate check that ignores spaces and case ("PAH1234" = "PAH 1234").
     */
    private function plateTaken(string $plate): bool
    {
        return Bus::whereRaw(
                "REPLACE(UPPER(BusPlateNo), ' ', '') = ?",
                [str_replace(' ', '', $plate)]
            )
            ->exists();
    }
}