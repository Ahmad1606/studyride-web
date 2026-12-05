<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    /**
     * Display the user management page (Students / Bus Drivers tabs).
     */
    public function index(Request $request)
    {
        $role         = $request->get('role', 'student');
        $search       = trim((string) $request->get('search', ''));
        $verification = $request->get('verification'); // verified | unverified
        $status       = $request->get('status');       // Active | Inactive

        // Only allow these two roles
        if (!in_array($role, ['student', 'bus_driver'])) {
            $role = 'student';
        }

        $query = User::where('UserRole', $role);

        // Search
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('UserName', 'like', "%{$search}%")
                    ->orWhere('UserEmail', 'like', "%{$search}%")
                    ->orWhere('UserMatricNo', 'like', "%{$search}%")
                    ->orWhere('UserContact', 'like', "%{$search}%");
            });
        }

        // Filter: verification
        if ($verification === 'verified') {
            $query->where('IsVerify', true);
        } elseif ($verification === 'unverified') {
            $query->where('IsVerify', false);
        }

        // Filter: account status
        if (in_array($status, ['Active', 'Inactive'])) {
            $query->where('AccountStatus', $status);
        }

        // Students waiting for verification are listed first
        $users = $query
            ->orderBy('IsVerify', 'asc')
            ->orderBy('UserName', 'asc')
            ->paginate(10)
            ->withQueryString();

        // Summary counts for the selected role
        $totalCount      = User::where('UserRole', $role)->count();
        $unverifiedCount = User::where('UserRole', $role)->where('IsVerify', false)->count();
        $inactiveCount   = User::where('UserRole', $role)->where('AccountStatus', 'Inactive')->count();

        // Tab badges
        $studentCount = User::where('UserRole', 'student')->count();
        $driverCount  = User::where('UserRole', 'bus_driver')->count();

        return view('admin.users.index', compact(
            'users',
            'role',
            'search',
            'verification',
            'status',
            'totalCount',
            'unverifiedCount',
            'inactiveCount',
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
        $driver->IsVerify = true;
        $driver->AccountStatus = 'Active';
        $driver->UserMatricNo = null;
        $driver->UserMatricCard = null;
        $driver->save();

        return redirect()
            ->route('users.index', ['role' => 'bus_driver'])
            ->with('success', 'Bus driver ' . $driver->UserName . ' created successfully.');
    }

    /**
     * Display a specific user.
     */
    public function show($id)
    {
        $user = User::whereIn('UserRole', ['student', 'bus_driver'])->findOrFail($id);

        return view('admin.users.show', compact('user'));
    }

    /**
     * Verify a student account.
     */
    public function verify($id)
    {
        $user = User::findOrFail($id);

        if ($user->UserRole !== 'student') {
            return redirect()
                ->back()
                ->with('error', 'Only student accounts can be verified.');
        }

        $user->IsVerify = true;
        $user->save();

        return redirect()
            ->back()
            ->with('success', $user->UserName . ' has been verified successfully.');
    }

    /**
     * Reject/unverify a student account.
     */
    public function reject($id)
    {
        $user = User::findOrFail($id);

        if ($user->UserRole !== 'student') {
            return redirect()
                ->back()
                ->with('error', 'Only student accounts can be rejected.');
        }

        $user->IsVerify = false;
        $user->save();

        return redirect()
            ->back()
            ->with('success', 'Verification for ' . $user->UserName . ' has been rejected.');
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

        // Remove the uploaded matric card file
        if ($user->UserMatricCard) {
            Storage::disk('public')->delete($user->UserMatricCard);
        }

        $user->tokens()->delete();
        $user->delete();

        return redirect()
            ->route('users.index', ['role' => 'student'])
            ->with('success', 'Student account for ' . $name . ' has been deleted.');
    }
}