<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    /**
     * GET /api/announcements (students and bus drivers).
     *
     * Live announcements for this user (Announcement::forUser): published,
     * not expired, audience Everyone or the user's role, and either for
     * everyone or sent to this user only (TargetUserID).
     * Order: Urgent -> Important -> Normal, then newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!in_array($user->UserRole, ['student', 'bus_driver'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Announcements are for students and bus drivers.',
            ], 403);
        }

        $announcements = Announcement::forUser($user)
            ->with([
                'bus:BusID,BusPlateNo',
                'schedule:ScheduleID,ScheduleName',
            ])
            ->orderByRaw("FIELD(Priority, 'Urgent', 'Important', 'Normal')")
            ->orderByRaw('COALESCE(PublishAt, created_at) DESC')
            ->limit(50)
            ->get()
            ->map(function (Announcement $announcement) {
                $published = $announcement->PublishAt ?? $announcement->created_at;

                return [
                    'AnnouncementID' => $announcement->AnnouncementID,
                    'Title' => $announcement->Title,
                    'Message' => $announcement->Message,
                    'Category' => $announcement->Category,
                    'Priority' => $announcement->Priority,
                    'Source' => $announcement->Source,
                    'PublishAt' => $published ? $published->format('Y-m-d H:i:s') : null,
                    'ExpireAt' => $announcement->ExpireAt
                        ? $announcement->ExpireAt->format('Y-m-d H:i:s')
                        : null,
                    'BusPlateNo' => optional($announcement->bus)->BusPlateNo,
                    'ScheduleName' => optional($announcement->schedule)->ScheduleName,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Announcements retrieved successfully.',
            'data' => $announcements,
        ], 200);
    }
}