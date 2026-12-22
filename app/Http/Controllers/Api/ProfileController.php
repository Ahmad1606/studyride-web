<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Update the authenticated user's profile.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'UserName' => ['required', 'string', 'max:255'],
            'UserContact' => ['nullable', 'string', 'max:20'],
        ]);

        // Get the user from the Sanctum authentication token.
        $user = $request->user();

        // Update only the fields allowed for profile editing.
        $user->UserName = $validated['UserName'];
        $user->UserContact = $validated['UserContact'] ?? null;

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'user' => $user->toMobileArray(),
        ], 200);
    }

    /**
     * PUT /api/profile/setup — first-time setup after the first sign-in.
     *
     * Student (Google sign-in): confirm name, phone number optional.
     * Bus driver: phone number optional + a new password of their own
     * (replaces the password the admin gave them).
     * Marks IsSetupComplete so the app stops showing the setup screen.
     */
    public function setup(Request $request)
    {
        $user = $request->user();
        $isDriver = $user->UserRole === 'bus_driver';

        $rules = [
            'UserName' => ['required', 'string', 'max:255'],
            'UserContact' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{7,20}$/'],
        ];

        if ($isDriver) {
            $rules['NewPassword'] = ['required', 'string', 'min:8'];
            $rules['ConfirmPassword'] = ['required', 'same:NewPassword'];
        }

        $validated = $request->validate($rules, [
            'UserContact.regex' => 'Enter a valid phone number, for example 012-3456789.',
            'ConfirmPassword.same' => 'The passwords do not match.',
        ]);

        if ($isDriver && Hash::check($validated['NewPassword'], $user->Password)) {
            return response()->json([
                'success' => false,
                'message' => 'Choose a new password, not the one the admin gave you.',
            ], 422);
        }

        $user->UserName = trim($validated['UserName']);
        $contact = trim((string) ($validated['UserContact'] ?? ''));
        $user->UserContact = $contact !== '' ? $contact : null;

        if ($isDriver) {
            $user->Password = Hash::make($validated['NewPassword']);
        }

        $user->IsSetupComplete = true;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Your account is set up.',
            'user' => $user->toMobileArray(),
        ], 200);
    }

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'CurrentPassword' => ['required', 'string'],
            'NewPassword' => ['required', 'string', 'min:8'],
            'ConfirmPassword' => ['required', 'same:NewPassword'],
        ]);

        $user = $request->user();

        // Verify the current password.
        if (!Hash::check($validated['CurrentPassword'], $user->Password)) {
            return response()->json([
                'success' => false,
                'message' => 'The current password is incorrect.',
            ], 422);
        }

        // Prevent using the same password again.
        if (Hash::check($validated['NewPassword'], $user->Password)) {
            return response()->json([
                'success' => false,
                'message' => 'The new password must be different from your current password.',
            ], 422);
        }

        // Hash and update the new password.
        $user->Password = Hash::make($validated['NewPassword']);

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully.',
        ], 200);
    }

}