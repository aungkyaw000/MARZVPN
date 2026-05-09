<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Server;
use App\Models\User;
use App\Services\MarzbanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // 1. Reseller Login ဝင်ခြင်း
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        // Password စစ်မယ်
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Email သို့မဟုတ် Password မှားနေပါတယ်'], 401);
        }

        // Account Ban ထားခြင်း ရှိမရှိ စစ်မယ်
        if (!$user->is_active) {
            return response()->json(['message' => 'သင့်အကောင့်ကို ပိတ်ထားပါသည်'], 403);
        }

        // သက်တမ်းကုန်မကုန် စစ်မယ် (Admin ဆိုရင် မစစ်ဘူး)
        if ($user->role !== 'admin' && $user->expired_at && now()->greaterThan($user->expired_at)) {
            return response()->json([
                'message' => 'Account Expired',
                'expired_at' => $user->expired_at->format('Y-m-d')
            ], 403);
        }

        // အကုန်မှန်ရင် Token ထုတ်ပေးမယ်
        return response()->json([
            'token' => $user->createToken('app-token')->plainTextToken,
            'user' => $user
        ]);
    }

   
}