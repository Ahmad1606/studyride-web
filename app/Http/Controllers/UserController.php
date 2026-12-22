<?php

namespace App\Http\Controllers;

use App\Models\BusCheckIn;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Display the user management page (Students / Bus Drivers tabs).
     */
    public function index(Request $request)
    {
        $role   = $request->get('role', 'student');
        $search = trim((string) $request->get('search', ''));
        $status = $request->get('status'); // Active | Inactive

        // Only allow these two roles
        if (!in_array($role, ['student', 'bus_driver'])) {
            $role = 'student';
        }

        $query = User::where('UserRole', $role);

        // Students: rides and reports in the trip records (delete rule).
        if ($role === 'student') {
            $query->withCount(['busCheckIns as rides_count', 'reportFeedbacks as reports_count']);
        }

        // Search
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('UserName', 'like', "%{$search}%")
                    ->orWhere('UserEmail', 'like', "%{$search}%")
                    ->orWhere('UserMatricNo', 'like', "%{$search}%")
                    ->orWhere('UserContact', 'like', "%{$search}%");
            });
        }

        // Filter: account status
        if (in_array($status, ['Active', 'Inactive'])) {
            $query->where('AccountStatus', $status);
        }

        $users = $query
            ->orderBy('UserName', 'asc')
            ->paginate(10)
            ->withQueryString();

        // Summary counts for the selected role
        $totalCount    = User::where('UserRole', $role)->count();
        $inactiveCount = User::where('UserRole', $role)->where('AccountStatus', 'Inactive')->count();

        // Students who checked in on a trip in the last 7 days
        $rodeWeekCount = $role === 'student'
            ? BusCheckIn::whereHas('operation', function ($q) {
                    $q->where('StartTime', '>=', now()->subDays(7));
                })
                ->distinct()
                ->count('UserID')
            : 0;

        // Tab badges
        $studentCount = User::where('UserRole', 'student')->count();
        $driverCount  = User::where('UserRole', 'bus_driver')->count();

        return view('admin.users.index', compact(
            'users',
            'role',
            'search',
            'status',
            'totalCount',
            'inactiveCount',
            'rodeWeekCount',
            'studentCount',
            'driverCount'
        ));
    }

    /**
     * Create a bus driver account (Manage Users > Drivers tab).
     */
    public function storeDriver(\Illuminate\Http\Request $request)
    {
        $validated = $request->validate([
            'UserName' => ['required', 'string', 'max:255'],
            'UserEmail' => ['required', 'email', 'max:255', 'unique:users,UserEmail'],
            'UserContact' => ['nullable', 'string', 'max:20'],
            'Password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'UserName' => 'name',
            'UserEmail' => 'email',
            'UserContact' => 'contact number',
            'Password' => 'password',
        ]);

        $driver = new \App\Models\User();
        $driver->UserName = trim($validated['UserName']);
        $driver->UserEmail = strtolower(trim($validated['UserEmail']));
        $driver->UserContact = $validated['UserContact'] ?? null;
        $driver->Password = \Illuminate\Support\Facades\Hash::make($validated['Password']);
        $driver->UserRole = 'bus_driver';
        // Must set their own password at first sign-in in the app.
        $driver->IsSetupComplete = false;
        $driver->AccountStatus = 'Active';
        $driver->UserMatricNo = null;
        $driver->save();

        return redirect()
            ->route('users.index', ['role' => 'bus_driver'])
            ->with('success', 'Bus driver ' . $driver->UserName . ' created successfully.');
    }

    /**
     * Display a specific user (profile + activity).
     * Students are verified by their UMPSA Google account, so there is no
     * manual verification step any more.
     */
    public function show($id)
    {
        $user = User::whereIn('UserRole', ['student', 'bus_driver'])->findOrFail($id);

        $monthAgo = now()->subDays(30);
        $recentRides = collect();

        if ($user->UserRole === 'student') {
            $avgRating = $user->reportFeedbacks()->whereNotNull('Rating')->avg('Rating');
            $counts = $user->tripRecordCounts();

            $activity = [
                'rides' => $counts['rides'],
                'rides_30' => $user->busCheckIns()->where('CheckInTime', '>=', $monthAgo)->count(),
                'reports' => $counts['reports'],
                'avg_rating' => $avgRating !== null ? number_format((float) $avgRating, 1) : null,
            ];

            $recentRides = $user->busCheckIns()
                ->with(['operation.bus', 'operation.schedule'])
                ->orderByDesc('CheckInTime')
                ->limit(5)
                ->get();
        } else {
            $activity = [
                'trips' => $user->drivenOperations()->count(),
                'trips_30' => $user->drivenOperations()->where('StartTime', '>=', $monthAgo)->count(),
                'on_trip' => $user->isOnTrip(),
            ];
        }

        $canDelete = $user->canBeDeleted();

        return view('admin.users.show', compact('user', 'activity', 'recentRides', 'canDelete'));
    }

    /**
     * Reset a student's or bus driver's password (forgot password).
     * The admin sets a new password and gives it to the user in person;
     * the user is signed out of the app and signs in with the new one.
     */
    public function resetPassword(Request $request, $id)
    {
        $user = User::whereIn('UserRole', ['student', 'bus_driver'])->findOrFail($id);

        $validated = $request->validateWithBag('resetPassword', [
            'NewPassword' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'NewPassword' => 'new password',
        ]);

        $user->Password = Hash::make($validated['NewPassword']);

        // A driver must replace the password the admin gave them
        // (first-time setup runs again at their next sign-in).
        if ($user->UserRole === 'bus_driver') {
            $user->IsSetupComplete = false;
        }

        $user->save();

        // Sign out of the mobile app everywhere.
        $user->tokens()->delete();

        return redirect()
            ->route('users.show', $user->UserID)
            ->with('success', 'Password for ' . $user->UserName . ' has been reset. Give them the new password in person. '
                . 'They were signed out of the app and must sign in again.');
    }

    /**
     * Activate a student or bus driver account.
     */
    public function activate($id)
    {
        $user = User::whereIn('UserRole', ['student', 'bus_driver'])->findOrFail($id);

        $user->AccountStatus = 'Active';
        $user->save();

        return redirect()
            ->back()
            ->with('success', $user->UserName . "'s account has been activated.");
    }

    /**
     * Deactivate a student or bus driver account.
     * The user is also logged out of the mobile app immediately.
     */
    public function deactivate($id)
    {
        $user = User::whereIn('UserRole', ['student', 'bus_driver'])->findOrFail($id);

        // Same rule as Manage Bus Driver: never sign a driver out mid-trip.
        if ($user->UserRole === 'bus_driver' && $user->isOnTrip()) {
            return redirect()
                ->back()
                ->with('error', $user->UserName . ' is on a trip right now. Deactivate after the trip is completed.');
        }

        $user->AccountStatus = 'Inactive';
        $user->save();

        // Revoke mobile app (Sanctum) tokens so the user is signed out
        $user->tokens()->delete();

        return redirect()
            ->back()
            ->with('success', $user->UserName . "'s account has been deactivated.");
    }

    /**
     * Delete a student account.
     * Bus driver accounts are deleted from the Manage Bus Driver module.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->UserRole !== 'student') {
            return redirect()
                ->back()
                ->with('error', 'Only student accounts can be deleted here.');
        }

        $name = $user->UserName;

        // A student with rides or reports is kept (User::canBeDeleted()).
        if (! $user->canBeDeleted()) {
            $counts = $user->tripRecordCounts();

            $parts = [];
            if ($counts['rides'] > 0) $parts[] = $counts['rides'] . ' ride(s)';
            if ($counts['reports'] > 0) $parts[] = $counts['reports'] . ' report(s)/feedback';

            return redirect()
                ->back()
                ->with('error', $name . ' has ' . implode(' and ', $parts)
                    . ' in the trip records, so the account cannot be deleted. Deactivate it instead.');
        }

        
        $user->tokens()->delete();
        $user->delete();

        return redirect()
            ->route('users.index', ['role' => 'student'])
            ->with('success', 'Student account for ' . $name . ' has been deleted.');
    }
}