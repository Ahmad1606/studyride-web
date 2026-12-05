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