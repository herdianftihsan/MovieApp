<?php

use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::post('/payment/callback', [TransactionController::class, 'callback'])->name('transaction.payment.callback');