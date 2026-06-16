<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\DeviceSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AgentController extends Controller
{
    /**
     * Register a device or retrieve its token.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string',
            'device_name' => 'sometimes|string',
            'ip_address' => 'sometimes|ip',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $device = Device::firstOrCreate(
                ['device_id' => $validated['device_id']],
                [
                    'device_name' => $validated['device_name'] ?? null,
                    'ip_address' => $validated['ip_address'] ?? null,
                    'status' => 'online',
                    'last_seen_at' => Carbon::now(),
                    'device_token' => Str::random(64),
                ]
            );

            // If the device already existed but has no token (unlikely), generate one.
            if (empty($device->device_token)) {
                $device->device_token = Str::random(64);
                $device->save();
            }

            // Log registration event
            DeviceEvent::create([
                'device_id' => $device->id,
                'event_type' => 'register',
                'payload' => $request->all(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Device Registered',
                'device_id' => $device->device_id,
                'device_token' => $device->device_token,
            ]);
        });
    }

    /**
     * Process a heartbeat.
     */
    public function heartbeat(Request $request)
    {
        $device = $this->authenticate($request);
        if (!$device) {
            return response()->json(['success' => false, 'message' => 'Invalid token'], 401);
        }

        $device->last_seen_at = Carbon::now();
        $device->status = 'online';
        $device->save();

        DeviceEvent::create([
            'device_id' => $device->id,
            'event_type' => 'heartbeat',
            'payload' => $request->all(),
        ]);

        return response()->json(['success' => true, 'message' => 'Heartbeat received']);
    }

    /**
     * Record a login event and start a session.
     */
    public function login(Request $request)
    {
        $device = $this->authenticate($request);
        if (!$device) {
            return response()->json(['success' => false, 'message' => 'Invalid token'], 401);
        }

        $session = DeviceSession::create([
            'device_id' => $device->id,
            'login_time' => Carbon::now(),
            'status' => 'active',
        ]);

        DeviceEvent::create([
            'device_id' => $device->id,
            'event_type' => 'login',
            'payload' => $request->all(),
        ]);

        return response()->json(['success' => true, 'message' => 'Login recorded', 'session_id' => $session->id]);
    }

    /**
     * Record a logout event and close the active session.
     */
    public function logout(Request $request)
    {
        $device = $this->authenticate($request);
        if (!$device) {
            return response()->json(['success' => false, 'message' => 'Invalid token'], 401);
        }

        $session = DeviceSession::where('device_id', $device->id)
            ->whereNull('logout_time')
            ->where('status', 'active')
            ->first();

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'No active session found'], 404);
        }

        $logoutTime = Carbon::now();
        $session->logout_time = $logoutTime;
        $session->session_duration = $logoutTime->diffInSeconds($session->login_time);
        $session->status = 'closed';
        $session->save();

        DeviceEvent::create([
            'device_id' => $device->id,
            'event_type' => 'logout',
            'payload' => $request->all(),
        ]);

        return response()->json(['success' => true, 'message' => 'Logout recorded']);
    }

    /**
     * Helper: authenticate using Bearer token or device_token field.
     */
    private function authenticate(Request $request)
    {
        $token = $request->bearerToken();
        if (!$token) {
            $token = $request->input('device_token');
        }
        if (!$token) {
            return null;
        }
        return Device::where('device_token', $token)->first();
    }

    /**
     * Determine if a device is considered online.
     */
    public static function isDeviceOnline(Device $device): bool
    {
        return $device->last_seen_at && Carbon::now()->diffInSeconds($device->last_seen_at) <= 60;
    }
}