<?php

namespace App\Http\Controllers\Api\My;

use App\Jobs\SendNotificationsReadEvent;
use Illuminate\Http\Request;

class ReadNotificationsBatchController
{
    /**
     * Mark notifications with given IDs as read.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $query = $user->unreadNotifications();

        $all = $request->boolean('all', false);
        $ids = (array) $request->input('notifications_ids', []);

        if (! $all && empty($ids)) {
            return response()->json(['message' => 'No notifications selected to be marked as read.'], 400);
        }

        if (! $all) {
            $query->whereIn('id', $ids);
        }

        // Mark notifications as read
        $count = $query->update(['read_at' => now()]);

        // Notify the user's devices (one FCM message per chunk of IDs)
        if ($count > 0) {
            SendNotificationsReadEvent::dispatch(
                $user->id,
                $all ? null : array_map('strval', $ids)
            );
        }

        return [
            'meta' => [
                'has_unread' => $user->unreadNotifications()->exists(),
            ],
        ];
    }
}
