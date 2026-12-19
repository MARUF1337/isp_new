<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RouterSyncLog;
use Illuminate\Http\Request;

class SyncLogController extends Controller
{
    public function index(Request $request)
    {
        $query = RouterSyncLog::with(['router', 'initiator']);

        foreach (['router_id' => null, 'status' => null, 'sync_type' => null] as $filter => $_) {
            if ($value = $request->get($filter)) {
                $query->where($filter, $value);
            }
        }

        $logs = $query->latest()->paginate(30)->withQueryString();

        $stats = [
            'total' => RouterSyncLog::count(),
            'failed' => RouterSyncLog::where('status', 'failed')->count(),
            'today' => RouterSyncLog::whereDate('created_at', today())->count(),
        ];

        return view('admin.sync-logs.index', compact('logs', 'stats'));
    }
}
