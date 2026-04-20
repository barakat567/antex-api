<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Notification::latest()->limit(50)->get();
        $unread = Notification::where('read', false)->count();

        return response()->json([
            'data'   => $notifications,
            'unread' => $unread,
        ]);
    }

    public function markRead(Notification $notification)
    {
        $notification->update(['read' => true]);
        return response()->json($notification);
    }

    public function markAllRead()
    {
        Notification::where('read', false)->update(['read' => true]);
        return response()->json(['message' => 'تم تعليم الكل كمقروء']);
    }

    public function destroy(Notification $notification)
    {
        $notification->delete();
        return response()->json(['message' => 'تم الحذف']);
    }
}
