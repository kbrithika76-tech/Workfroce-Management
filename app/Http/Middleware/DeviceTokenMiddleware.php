<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Device;

class DeviceTokenMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
            return response()->json(['error' => 'Missing Authorization header'], 401);
        }
        $token = $matches[1];
        $device = Device::where('device_token', $token)->first();
        if (!$device) {
            return response()->json(['error' => 'Invalid device token'], 401);
        }
        // Attach device to request for controller use
        $request->attributes->set('device', $device);
        return $next($request);
    }
}
?>
