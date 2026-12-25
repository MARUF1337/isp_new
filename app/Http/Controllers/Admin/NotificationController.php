<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    /** Self-healing: create broadcast_notifications on environments where migrations were not run. */
    private static function ensureTable(): void
    {
        if (Schema::hasTable('broadcast_notifications')) {
            return;
        }

        Schema::create('broadcast_notifications', function ($table) {
            $table->id();
            $table->string('category')->default('general');
            $table->string('title');
            $table->text('message');
            $table->string('code')->nullable();
            $table->string('priority')->default('normal');
            $table->string('display_type')->default('popup');
            $table->string('status')->default('active');
            $table->string('target_audience')->default('all');
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->boolean('dismissible')->default(true);
            $table->boolean('pinned')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function index(Request $request)
    {
        self::ensureTable();
        $query = Notification::query();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }
        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $notifications = $query->orderByDesc('pinned')->orderByDesc('sort_order')->paginate(20)->withQueryString();

        return view('admin.notifications.index', compact('notifications'));
    }

    public function create()
    {
        return view('admin.notifications.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
            'code' => 'nullable|string|max:100',
            'priority' => 'required|in:low,normal,high,urgent',
            'display_type' => 'required|in:popup,alert,card',
            'status' => 'required|in:active,inactive',
            'target_audience' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'dismissible' => 'boolean',
            'pinned' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $data['dismissible'] = $request->boolean('dismissible');
        $data['pinned'] = $request->boolean('pinned');

        Notification::create($data);

        return redirect()->route('admin.notifications.index')->with('success', 'Notification created.');
    }

    public function edit(Notification $notification)
    {
        return view('admin.notifications.edit', compact('notification'));
    }

    public function update(Request $request, Notification $notification)
    {
        $data = $request->validate([
            'category' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
            'code' => 'nullable|string|max:100',
            'priority' => 'required|in:low,normal,high,urgent',
            'display_type' => 'required|in:popup,alert,card',
            'status' => 'required|in:active,inactive',
            'target_audience' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'dismissible' => 'boolean',
            'pinned' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $data['dismissible'] = $request->boolean('dismissible');
        $data['pinned'] = $request->boolean('pinned');

        $notification->update($data);

        return redirect()->route('admin.notifications.index')->with('success', 'Notification updated.');
    }

    public function destroy(Notification $notification)
    {
        $notification->delete();
        return redirect()->route('admin.notifications.index')->with('success', 'Notification deleted.');
    }

    public function toggle(Notification $notification)
    {
        $notification->update(['status' => $notification->status === 'active' ? 'inactive' : 'active']);
        return back()->with('success', 'Notification status updated.');
    }

    public function expirySettings()
    {
        return view('admin.notifications.expiry-settings');
    }
}