<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DeviceService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;

class TransactionController extends Controller
{
    public function __construct()
    {
        MidtransConfig::$serverKey = config('midtrans.server_key');
       MidtransConfig::$isProduction = config('midtrans.is_production');
       MidtransConfig::$isSanitized = config('midtrans.is_sanitized');
       MidtransConfig::$is3ds = config('midtrans.is_3ds');
    }

    public function checkout(Request $request){
        $user = Auth::user();

        $request->validate([
            'plan_id' => 'required|exists:plans,id'
        ]);

        $transactionNumber = 'ORDER-'.time() . '-'. $user->id;

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'plan_id' => $request->plan_id,
            'transaction_number' => $transactionNumber,
            'total_amount' => intval($request->amount),
            'payment_status' => 'pending'
        ]);

        $payload = [
            'transaction_details' => [
                'order_id' => $transaction->transaction_number,
                'gross_amount' => $transaction->total_amount
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
            ],
            'item_details' => [
                [
                    'id' => $request->plan_id,
                    'price' => $transaction->total_amount,
                    'quantity' => 1,
                    'name' => $transaction->plan->title
                ]
            ]
        ];

        try {
            $snapToken = Snap::getSnapToken($payload);

           $transaction->update([
                'snap_token' => $snapToken
            ]);

            return response()->json([
                'status' => 'success',
                'snap_token' => $snapToken,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to create transaction: ' . $e->getMessage()], 500);
        }
    }

    public function callback(Request $request)
    {
        $serverKey = config('midtrans.server_key');
        $hashed = hash("sha512", $request->order_id . $request->status_code . $request->gross_amount . $serverKey);
        if ($hashed == $request->signature_key) {
           $transaction = Transaction::with(['user', 'plan'])->where('transaction_number', $request->order_id)->first();

           if ($transaction){
            $paymentStatus = 'pending';
            if ($request->transaction_status == 'capture' || $request->transaction_status == 'settlement') {
                $paymentStatus = 'success';
                // Activate user's plan or membership
                $user = $transaction->user;
                $plan = $transaction->plan;
                

                try {
                    DB::beginTranscation();

                    $user->memberships()->create([
                        'plan_id' => $plan->id,
                        'start_date' => now(),
                        'end_date' => now()->addDays($plan->duration),
                        'active' => true,
                    ]);

                    $transaction->update([
                        'payment_status' => $paymentStatus,
                        'midtrans_transaction_id' => $request->transaction_id,
                    ]);

                    DB::commit();
                } catch (\Throwable $e) {
                    Log::error('Failed to activate membership: ' . $e->getMessage());
                    return response()->json(['status' =>'error','message' => 'Failed to activate membership'], 500);
                }
           }elseif ($request->transaction_status == 'deny' || $request->transaction_status == 'cancel' || $request->transaction_status == 'expire') {
                $paymentStatus = 'failed';
                $transaction->update([
                'payment_status' => $paymentStatus,
                'midtrans_transaction_id' => $request->transaction_id,
            ]);

            } 

            
            return response()->json(['status' => 'success']);
           } else {
            return response()->json(['status' => 'error', 'message' => 'Transaction not found'], 404);
        }
    }

}
}
