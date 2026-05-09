<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // User သည် Login ဝင်ထားပြီး Role က admin ဖြစ်မှ ရှေ့ဆက်သွားခွင့်ပြုမည်
        if ($request->user() && $request->user()->role === 'admin') {
            return $next($request);
        }

        // မဟုတ်ရင် 403 Forbidden ပြမယ်
        return response()->json(['message' => 'Unauthorized: Admin access only'], 403);
    }
}