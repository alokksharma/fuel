<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * List user activity history.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ActivityLog::with('user:id,name,email')->latest();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        $logs = $query->paginate(25);

        return response()->json([
            'success' => true,
            'data' => [
                'activity_logs' => $logs,
            ],
        ], 200);
    }

    /**
     * Show a specific activity log entry.
     */
    public function show(ActivityLog $activityLog): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'activity_log' => $activityLog->load('user:id,name,email'),
            ],
        ], 200);
    }
}
