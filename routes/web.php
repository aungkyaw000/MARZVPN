<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SubscriptionController;
Route::get('/', function () {
    return view('welcome');
});


// Route::get('/vip/{username}', [SubscriptionController::class, 'fetchSubscription']);

// လူကြည့်ဖို့ Dashboard (ပန်းရောင်/အပြာရောင် Dashboard ပေါ်မယ့်ဟာ)
// Route::get('/dashboard/{username}', [SubscriptionController::class, 'showDashboard']);

// App ထဲထည့်ဖို့ (Config စာသား သီးသန့်ပဲ ထွက်မယ့်ဟာ)
Route::get('/vip/{username}', [SubscriptionController::class, 'fetchSubscription']);


Route::get('/vip/{servername}/{username}', [SubscriptionController::class, 'fetchSubscriptionWithServer']);




Route::get('/suprise', function () {
    return view('suprise');
});