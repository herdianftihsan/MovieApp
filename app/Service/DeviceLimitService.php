<?php

namespace App\Service;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Support\Str;
use Jenssegers\Agent\Facades\Agent;

class DeviceLimitService
{
    public function registerDevice(User $user){
        $eviceInfo = $this->getDeviceInfo();

        $existingDevice = $this->findExistingDevice($user, $eviceInfo);
        if($existingDevice){
            $existingDevice->update(['last_active' => now()]);
            session(['device_id' => $existingDevice->device_id]);
            return $existingDevice;
        }
        if($this->hasReachedDeviceLimit($user)){
            return false;
        }   
        $device =$this->createNewDevice($user, $eviceInfo);
        session(['device_id' => $device->device_id]);   
        return $device;
    }

    public function logoutDevice($deviceid){
        UserDevice::where('device_id',$deviceid)->delete();
        session()->forget('device_id');
    }

    private function createNewDevice(User $user, array $deviceInfo){
        return UserDevice::create([
            'user_id' => $user->id,
            'device_name' => $deviceInfo['device_name'],
            'device_id' => $this->generetDeviceId(),
            'device_type' => $deviceInfo['device_type'],
            'platform' => $deviceInfo['platform'],
            'platform_version' => $deviceInfo['platform_version'],
            'browser' => $deviceInfo['browser'],
            'browser_version' => $deviceInfo['browser_version'],
            'last_active' => now(),
        ]);
    }

    private function generetDeviceId(){
        return Str::random(32);
    }

    private function findExistingDevice(User $user, array $deviceInfo){
        return $user->devices()
            ->where('device_type', $deviceInfo['device_type'])
            ->where('platform', $deviceInfo['platform'])
            ->where('platform_version', $deviceInfo['platform_version'])
            ->where('browser', $deviceInfo['browser'])
            ->where('browser_version', $deviceInfo['browser_version'])
            ->first();
    }

    private function getDeviceInfo(){
        return [
            'device_name' => $this->generetDeviceName(),
            'device_type' => Agent::isDesktop() ? 'desktop' 
                : (Agent::isPhone() ? 'phone' 
                : (Agent::isTablet() ? 'tablet' : 'unknown')),
            'platform' => Agent::platform(),
            'platform_version' => Agent::version(Agent::platform()),
            'browser' => Agent::browser(),
            'browser_version' => Agent::version(Agent::browser()),
        ];
    }

    public function generetDeviceName(){
        return ucfirst(Agent::platform()) . ' '. ucfirst(Agent::browser());
    }

    private function hasReachedDeviceLimit(User $user){
        $maxDevices = $user->getCurrentPlan()->max_devices  ?? 1;
        return UserDevice::where('user_id', $user->id)->count() >= $maxDevices;
    }
}
