<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Poll: auto-cleanup old notifications, return unread count + recent 20.
     */
    public function poll()
    {
        $user = Auth::user();

        // Auto-cleanup: delete notifications older than 30 days
        Notification::where('user_id', $user->id)
            ->where('created_at', '<', now()->subDays(30))
            ->delete();

        $unreadCount = Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        $notifications = Notification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(function ($n) {
                return [
                    'id'       => $n->id,
                    'type'     => $n->type,
                    'title'    => $n->title,
                    'message'  => $n->message,
                    'link'     => $n->link,
                    'is_read'  => $n->is_read,
                    'time_ago' => $n->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'unread' => $unreadCount,
            'items'  => $notifications,
        ]);
    }

    /**
     * Mark all notifications as read for the current user.
     */
    public function markRead()
    {
        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }
}