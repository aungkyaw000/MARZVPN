<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\VpnController;
use Illuminate\Support\Facades\Route;

// Flutter က ဒီလမ်းကြောင်းတွေကို ခေါ်ရမယ်
// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

// 1. Login Route (Token မလို)
Route::post('/login', [AuthController::class, 'login']);

// 2. Protected Routes (Token လိုမယ်)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/servers', [VpnController::class, 'getServers']);

    // VPN Key ထုတ်ခြင်း (Reseller တွေ သုံးမယ်)
    // ဒီနေရာမှာ Expire ဖြစ်နေရင် သုံးမရအောင် ထပ်ပိတ်လို့ရပါတယ်
    Route::post('/vpn/create', [VpnController::class, 'create']);

    // Admin Only Routes (Main Admin ပဲ သုံးရမယ်)
    // Route::middleware('check.admin')->group(function () {

    // });

    Route::middleware('check.admin')->group(function () {
        // Server Routes
        Route::get('/admin/servers', [AdminController::class, 'getServers']);
        Route::post('/admin/server', [AdminController::class, 'addServer']);
        Route::put('/admin/server/{id}', [AdminController::class, 'updateServer']);
        Route::delete('/admin/server/{id}', [AdminController::class, 'deleteServer']);

        // VPN User Routes
        Route::get('/admin/vpn-users', [AdminController::class, 'getVpnUsers']);

        // Sync လုပ်ဖို့ (Data ဖြည့်ဖို့)
        Route::post('/admin/vpn-users/sync', [AdminController::class, 'syncUsers']);
        Route::delete('/admin/vpn-user/{id}', [AdminController::class, 'deleteVpnUser']);
        Route::put('/admin/vpn-user/{id}', [AdminController::class, 'updateVpnUser']);

        // ... Other routes ...
        Route::post('/admin/get-settings', [AdminController::class, 'getSettings']);
        Route::post('/admin/update-settings', [AdminController::class, 'updateSettings']);

        Route::post('/reseller/create', [AdminController::class, 'createReseller']);
        Route::post('/reseller/renew/{id}', [AdminController::class, 'renewReseller']);

// Controller ထဲက နာမည်တွေနဲ့ ကိုက်အောင် ပြင်လိုက်ပါပြီ
        Route::get('/admin/servers/{id}/host-settings', [AdminController::class, 'getHostSettings']);
        Route::post('/admin/servers/{id}/update-host', [AdminController::class, 'updateHost']);

                                                                                  // Reseller စာရင်းကို ယူမယ့် route
        Route::get('/admin/resellers', [AdminController::class, 'getResellers']); // 👈 ဒါလေး ထည့်ပါ

        Route::post('/admin/vpn-user/{id}/reset-traffic', [AdminController::class, 'resetUserTraffic']);

        Route::get('/admin/servers/{id}/system', [AdminController::class, 'getSystemStats']);

        // Marzban ဆာဗာအသစ်ထဲကို Database က User တွေ အကုန်ပြန်သွင်းရန် (Restore/Sync)
        Route::post('/admin/servers/{id}/restore', [AdminController::class, 'restoreServerUsers']);
    });
});

// Route::get('/vip/{username}', [SubscriptionController::class, 'fetchSubscription']);
