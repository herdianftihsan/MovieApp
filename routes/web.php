<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MovieController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SubscribeController;
use App\Http\Controllers\TransactionController;
use App\Models\Movie;


Route::get('/', [MovieController::class,'index']);

Route::get('/home', [MovieController::class,'index'])->name('home');
Route::get('/movies',[MovieController::class,'all'])->name('movies.index');
Route::get('/movies/search',[MovieController::class, 'search'])->name('movies.search');
Route::get('/movie/{movie:slug}', [MovieController::class,'show'])->name('movies.show');
Route::get('/categories/{category}',[CategoryController::class,'show'])->name('categories.show');

Route::post('/checkout',[TransactionController::class,'checkout'])->name('checkout');

Route::post('/logout',function (Request $request)  {
    return app(\Laravel\Fortify\Http\Controllers\AuthenticatedSessionController::class)->destroy($request);
})->name('logout')->middleware(['auth','logout.device']);

Route::get('/subscribe/plans',[SubscribeController::class,'showPlans'])->name('subscribe.plans');
Route::get('/subscribe/plan/{plan}',[SubscribeController::class,'checkoutPlan'])->name('subscribe.checkout');
Route::post('/subscribe/checkout',[SubscribeController::class,'processCheckout'])->name('subscribe.process');
Route::get('/subscribe/success',[SubscribeController::class,'showSuccess'])->name('subscribe.success');

Route::get('/test-expired' ,function () {
    $memberships = \App\Models\Membership::find(1);
    event(new \App\Events\MembershipHasExpired($memberships));

    return 'Event Fired';
});