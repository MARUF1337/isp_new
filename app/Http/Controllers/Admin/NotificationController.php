<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = Notification::where('notifiable_id', auth()->id());

        if ($request->get('unread')) {
            $query->whereNull('read_at');
        }

        $notifications = $query->latest()->paginate(25)->withQueryString();

        return view('admin.notifications.index', [
            'notifications' => $notifications,
            'unread' => Notification::where('notifiable_id', auth()->id())->whereNull('read_at')->count(),
        ]);
    }

    public function readAll(Request $request)
    {
        Notification::where('notifiable_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function read(Notification $notification)
    {
        abort_unless($notification->notifiable_id === auth()->id(), 403);
        $notification->markAsRead();

        return back();
    }
}
