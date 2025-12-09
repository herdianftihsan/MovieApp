<?php

namespace App\Http\Middleware;

use App\Models\UserDevice;
use App\Service\DeviceLimitService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckDeviceLimit
{

    protected $deviceService;

    public function __construct(DeviceLimitService $deviceService)
    {
        $this->deviceService = $deviceService;
    }
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        $user = Auth::user();
        if (!$user) {

            return $next($request);
        }

        if ($request->routeIs('login') || $request->routeIs('logout')) {
            return $next($request);
        }

        $sessionDevice = session('device_id');
        $device = UserDevice::where('user_id', $user->id)
            ->where('device_id', $sessionDevice)
            ->first();

        if (!$device) {
            $device = $this->deviceService->registerDevice($user);
            if (!$device) {
                Auth::logout();
                return redirect()->route('login')
                ->withErrors(['device' => 'Anda telah Mencapai batas Maximum Perangkat Anda ,Silahkan Logout Dari perangkat lain']);
            }
        }
        return $next($request);
    }
}
