<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ActivityLogController extends Controller
{
    /**
     * Store a new activity log.
     *
     * Expected JSON payload:
     * {
     *   "device_id": null|int,
     *   "username": "string",
     *   "process_name": "string",
     *   "window_title": "string|null",
     *   "application_name": "string|null"
     * }
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'nullable|integer',
            'username' => 'required|string',
            'process_name' => 'required|string',
            'window_title' => 'nullable|string',
            'application_name' => 'nullable|string',
        ]);

        $activity = ActivityLog::create($validated);

        Log::info('Activity log recorded', [
            'device_id' => $activity->device_id,
            'username' => $activity->username,
            'process_name' => $activity->process_name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Activity logged successfully',
            'data' => $activity,
        ]);
    }
}
