<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use GuzzleHttp\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Auth;

class SubscribeController extends Controller implements HasMiddleware
{
    public static function middleware(){
        return [
            'auth',
        ];
    }
    function showPlans(){
        $plans = Plan::all();
        return view('subscription.plans',compact('plans'));
    }
    function checkoutPlan(Plan $plan){
        $user = Auth::user();
        return view('subscription.checkout',compact('plan','user'));
    }

    public function processCheckout(Request $request){
        $user = Auth::user();
        $plan = Plan::findOrFail($request->plan_id);
        $user->memberships()->create([
            'plan_id' =>$plan->id,
            'active' => true,
            'start_date' => now(),
            'end_date' =>  now()->addDays($plan->duration) 
        ]);

        return redirect()->route('subscribe.success');
    }

    public function showSuccess(){
        return view('subscription.success');   
    }
}
