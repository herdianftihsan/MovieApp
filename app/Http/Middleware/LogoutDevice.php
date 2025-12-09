<?php

namespace App\Http\Middleware;

use App\Models\UserDevice;
use App\Service\DeviceLimitService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class LogoutDevice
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

    private function isLoginRequest(Request $request)
    {
        return $request->is('logout') || Route::currentRouteName() === 'logout';
    }
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isLoginRequest($request)) {
            $deviceid = Session::get('deviceid');
            if ($deviceid) {
                # code...
                $this->deviceService->logoutDevice($request);
            }
        }
        return $next($request);
    }
}
