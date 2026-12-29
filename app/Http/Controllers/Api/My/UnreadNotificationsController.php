<?php

namespace App\Http\Controllers\Api\My;

use App\Filters\UpdatedAfter;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class UnreadNotificationsController
{
    public function index(Request $request, UpdatedAfter $updatedAfter)
    {
        $user = $request->user();
        $page = (int) $request->query('page', 1);
        $perPage = (int) $request->query('per_page', 50);

        $query = $user->unreadNotifications();
        $query = $updatedAfter->apply($query, $request->query('updated_after'), 'created_at');

        $notifications = $query
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        // Send the timestamp of the last notification to the clients
        $maxUpdatedAt = null;
        if ($page === 1 && $notifications->isNotEmpty()) {
            $maxUpdatedAt = Carbon::parse($notifications->first()->created_at)->getTimestamp();
        }

        return NotificationResource::collection($notifications)
            ->additional(['max_updated_at' => $maxUpdatedAt]);
    }
}
