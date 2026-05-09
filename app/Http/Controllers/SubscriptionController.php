<?php

namespace App\Http\Controllers;

use App\Models\VpnUser;
use Illuminate\Support\Facades\Http;

class SubscriptionController extends Controller
{
    // public function fetchSubscription($username)
    // {
    //     $user = \App\Models\VpnUser::with('server')->where('username', $username)->first();
        
    //     if (! $user) {
    //         return response("Not Found", 404);
    //     }

    //     $userAgent = request()->header('User-Agent');
    //     $isBrowser = preg_match('/(mozilla|chrome|safari|edge|firefox)/i', strtolower($userAgent ?? ''));

    //     $originalUrl = ltrim($user->getRawOriginal('subscription_url'), '/');

    //     if (!str_starts_with($originalUrl, 'http')) {
    //         $server = $user->server;
    //         if ($server) {
    //             $protocol = $server->port == 443 ? 'https' : 'http';
                
    //             // 🌟 Space တွေပါနေရင် ရှင်းထုတ်မယ် (trim သုံးထားသည်)
    //             $domain = trim((string) $server->domain);
    //             $ip = trim((string) $server->ip_address);
                
    //             // Domain အစစ်ရှိရင် Domain သုံးမယ်၊ မရှိရင် IP သုံးမယ်
    //             $host = !empty($domain) ? $domain : $ip;
                
    //             // Host က လုံးဝမရှိဘူးဆိုရင် App မဟန်းအောင် Error တန်းပြမယ်
    //             if (empty($host)) {
    //                 \Illuminate\Support\Facades\Log::error("Host missing for Server ID: {$server->id}");
    //                 return response("Server Host Configuration Error", 500);
    //             }

    //             if ($server->port == 80 || $server->port == 443) {
    //                 $originalUrl = "{$protocol}://{$host}/{$originalUrl}";
    //             } else {
    //                 $originalUrl = "{$protocol}://{$host}:{$server->port}/{$originalUrl}";
    //             }
    //         }
    //     }

    //     // Marzban ဆီက Config ဆွဲယူမယ်
    //     try {
    //         $response = \Illuminate\Support\Facades\Http::withoutVerifying()
    //             ->withHeaders(['User-Agent' => $userAgent])
    //             ->get($originalUrl);
                
    //         $configs = $response->successful() ? $response->body() : "";
    //     } catch (\Exception $e) {
    //         \Illuminate\Support\Facades\Log::error("Fetch Config Error for {$username}: " . $e->getMessage());
    //         $configs = "";
    //     }

    //     if ($isBrowser) {
    //         $usedGB  = round($user->used_traffic / (1024 ** 3), 2);
    //         $limitGB = $user->data_limit > 0 ? round($user->data_limit / (1024 ** 3), 2) : '∞';
    //         $expiry  = $user->expired_at ? date('d-M-Y', strtotime($user->expired_at)) : 'Unlimited';

    //         return view('subscription_info', [
    //             'user'    => $user,
    //             'usedGB'  => $usedGB,
    //             'limitGB' => $limitGB,
    //             'expiry'  => $expiry,
    //             'configs' => $configs,
    //         ]);
    //     }

    //     $total  = (int) $user->data_limit;
    //     $used   = (int) $user->used_traffic;
    //     $expire = $user->expired_at ? strtotime($user->expired_at) : 0;
    //     $userInfo = "upload=0;download={$used};total={$total};expire={$expire}";

    //     return response($configs, 200)
    //         ->header('Content-Type', 'text/plain; charset=utf-8')
    //         ->header('Subscription-Userinfo', $userInfo)
    //         ->header('Profile-Update-Interval', '12')
    //         ->header('Profile-Title', $username)
    //         ->header('Profile-Web-Page-Url', url()->current()) 
    //         ->header('Access-Control-Expose-Headers', 'Subscription-Userinfo');
    // }


    // // 🌟 အသစ် (Route အသစ်ကနေ ဝင်လာမယ့် ကောင်တွေအတွက်)
    // public function fetchSubscriptionWithServer($servername, $username) 
    // {
    //     // အလွယ်ဆုံးနည်းကတော့ - Username က Unique (တစ်ခုတည်း) ဖြစ်နေပြီးသားမို့လို့ 
    //     // Server Name ပါလာလည်း အောက်ကနေ အဟောင်းကိုပဲ ပြန်လှမ်းခေါ်ခိုင်းလိုက်ရုံပါပဲ။ 
    //     // (ဒါဆို Code နှစ်ခါ ရေးစရာ မလိုတော့ပါဘူး)
    //     return $this->fetchSubscription($username);

    //     /* 💡 (မှတ်ချက် - တကယ်လို့ Server Name ကိုပါ အတိအကျ Database ထဲကနေ ပြန်စစ်ပြီးမှ 
    //     User ကို ရှာချင်တယ် ဆိုရင်တော့ ဒီနေရာမှာ Server ရှာတဲ့ Code တွေ သီးသန့် ရေးလို့ရပါတယ်) 
    //     */
    // }


    // ၁။ ရိုးရိုး /vip/{username} နဲ့ လာတဲ့ကောင်တွေအတွက် (မူလအတိုင်း)
    public function fetchSubscription($username)
    {
        $user = \App\Models\VpnUser::with('server')->where('username', $username)->first();
        
        if (! $user) {
            return response("Not Found", 404);
        }

        return $this->processSubscription($user, $username);
    }

    // ၂။ 🌟 အဓိက ပြင်လိုက်သောအပိုင်း (/vip/P20/SirAKM အစရှိသဖြင့် လာတဲ့ကောင်တွေအတွက်)
    public function fetchSubscriptionWithServer($servername, $username) 
    {
        // 💡 သတိပြုရန်: Database ထဲမှာ P20, PKW ဆိုတာကို 'name' column နဲ့ မှတ်ထားတာလား၊ 'code' column နဲ့ မှတ်ထားတာလား ဆိုတာကို အောက်က 'name' နေရာမှာ ပြင်ပေးပါ။
        $server = \App\Models\Server::where('name', $servername)->first(); 

        if (!$server) {
            return response("Server Not Found", 404);
        }

        // Server ID ရော၊ Username ရော ၂ ခုလုံး တိုက်ဆိုင်မှသာ DB ထဲကနေ ဆွဲထုတ်မယ်
        $user = \App\Models\VpnUser::with('server')
                    ->where('server_id', $server->id)
                    ->where('username', $username)
                    ->first();
        
        if (! $user) {
            // P20 မှာ User ဖျက်လိုက်ရင် ဒီနေရာကို ရောက်လာပြီး Data လုံးဝ မချပေးတော့ပါဘူး
            return response("User Not Found on this specific server", 404);
        }

        return $this->processSubscription($user, $username);
    }

    // ၃။ Config တွေ ဆွဲထုတ်တဲ့အပိုင်း (Code ထပ်ခါထပ်ခါ မဖြစ်အောင် သီးသန့် ခွဲထုတ်လိုက်သည်)
    private function processSubscription($user, $username)
    {
        $userAgent = request()->header('User-Agent');
        $isBrowser = preg_match('/(mozilla|chrome|safari|edge|firefox)/i', strtolower($userAgent ?? ''));

        $originalUrl = ltrim($user->getRawOriginal('subscription_url'), '/');

        if (!str_starts_with($originalUrl, 'http')) {
            $server = $user->server;
            if ($server) {
                $protocol = $server->port == 443 ? 'https' : 'http';
                
                $domain = trim((string) $server->domain);
                $ip = trim((string) $server->ip_address);
                
                $host = !empty($domain) ? $domain : $ip;
                
                if (empty($host)) {
                    \Illuminate\Support\Facades\Log::error("Host missing for Server ID: {$server->id}");
                    return response("Server Host Configuration Error", 500);
                }

                if ($server->port == 80 || $server->port == 443) {
                    $originalUrl = "{$protocol}://{$host}/{$originalUrl}";
                } else {
                    $originalUrl = "{$protocol}://{$host}:{$server->port}/{$originalUrl}";
                }
            }
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withoutVerifying()
                ->withHeaders(['User-Agent' => $userAgent])
                ->get($originalUrl);
                
            $configs = $response->successful() ? $response->body() : "";
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Fetch Config Error for {$username}: " . $e->getMessage());
            $configs = "";
        }

        if ($isBrowser) {
            $usedGB  = round($user->used_traffic / (1024 ** 3), 2);
            $limitGB = $user->data_limit > 0 ? round($user->data_limit / (1024 ** 3), 2) : '∞';
            $expiry  = $user->expired_at ? date('d-M-Y', strtotime($user->expired_at)) : 'Unlimited';

            return view('subscription_info', [
                'user'    => $user,
                'usedGB'  => $usedGB,
                'limitGB' => $limitGB,
                'expiry'  => $expiry,
                'configs' => $configs,
            ]);
        }

        $total  = (int) $user->data_limit;
        $used   = (int) $user->used_traffic;
        $expire = $user->expired_at ? strtotime($user->expired_at) : 0;
        $userInfo = "upload=0;download={$used};total={$total};expire={$expire}";

        return response($configs, 200)
            ->header('Content-Type', 'text/plain; charset=utf-8')
            ->header('Subscription-Userinfo', $userInfo)
            ->header('Profile-Update-Interval', '12')
            ->header('Profile-Title', $username)
            ->header('Profile-Web-Page-Url', url()->current()) 
            ->header('Access-Control-Expose-Headers', 'Subscription-Userinfo');
    }
}