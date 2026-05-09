<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Server;
use App\Models\VpnUser;
use App\Services\MarzbanService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VpnController extends Controller
{
    // public function create(Request $request, MarzbanService $service)
    // {
    //     // ၁။ Validation 
    //     $request->validate([
    //         'name'        => 'nullable|string', // 👈 ဒါလေး ထပ်တိုးပါ
    //         'expire_date' => 'nullable|date', 
    //         'data_limit'  => 'nullable|numeric', 
    //         'server_id'   => 'required|exists:servers,id',
    //         'username'    => 'nullable|alpha_dash|unique:vpn_users,username',
    //         'note'        => 'nullable|string',
    //         'protocols'   => 'nullable|array', 
    //         'on_hold'     => 'nullable|boolean' // မပို့လိုက်ရင် Error မတက်အောင် nullable ထပ်ထည့်ပေးထားတယ်
    //     ]);

    //     $server = Server::find($request->server_id);
    //     if (!$server) {
    //         return response()->json(['message' => 'Server not found'], 404);
    //     }

    //     $username = $request->username ?? 'user_' . Str::random(6);

    //     // ၂။ Protocol ရွေးချယ်ခြင်း
    //     $selectedProtocols = $request->protocols ?? ['vless' => true, 'vmess' => true, 'trojan' => true];
        
    //     // Boolean အမှန်ဖြစ်အောင် စစ်ထုတ်ခြင်း
    //     $onHold = filter_var($request->on_hold, FILTER_VALIDATE_BOOLEAN);

    //     // ၃။ Marzban Service ကို ခေါ်မယ်
    //     $result = $service->createUser(
    //         $server, 
    //         $username, 
    //         $request->expire_date, 
    //         $request->data_limit, 
    //         $selectedProtocols, 
    //         $request->note,
    //         $onHold
    //     );

    //     if ($result['status']) {
    //         try {
    //             // ၄။ Database သိမ်းခြင်း (Error ကင်းအောင် ပြင်ဆင်ထားသည်)
    //             $vpnUser = VpnUser::create([
    //                 'server_id'        => $server->id,
    //                 'username'         => $username,
    //                 'name'             => $request->name, // 👈 ဒါလေး ထပ်တိုးပါ
    //                 'status'           => $onHold ? 'disabled' : 'active', // 👈 'disabled' လို့ ပြောင်းထားသည်
    //                 'proxies'          => json_encode($selectedProtocols), // 👈 Array ကို JSON String ပြောင်းသိမ်းမည်
    //                 'expired_at'       => $request->expire_date,
    //                 'data_limit'       => $request->data_limit ? (int) ($request->data_limit * 1024 * 1024 * 1024) : 0, // 👈 (int) ခံထားသည်
    //                 'used_traffic'     => 0, // 👈 အသစ်ဖြစ်လို့ 0 အတိအကျ ထည့်မည်
    //                 'subscription_url' => $result['subscription_url'],
    //                 'note'             => $request->note,
    //             ]);

    //             return response()->json([
    //                 'status'   => true,
    //                 'username' => $vpnUser->username,
    //                 'link'     => $vpnUser->subscription_url, 
    //                 'message'  => 'User created successfully'
    //             ]);

    //         } catch (\Exception $e) {
    //             return response()->json(['status' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
    //         }
    //     }

    //     return response()->json($result, 400);
    // }


    // public function create(Request $request, \App\Services\MarzbanService $service)
    // {
    //     // ၁။ Validation 
    //     $request->validate([
    //         'name'        => 'nullable|string', 
    //         'expire_date' => 'nullable|date', 
    //         'data_limit'  => 'nullable|numeric', 
    //         'server_id'   => 'required|exists:servers,id',
    //         'username'    => 'nullable|alpha_dash|unique:vpn_users,username',
    //         'note'        => 'nullable|string',
    //         'protocols'   => 'nullable|array', 
    //         'on_hold'     => 'nullable|boolean' 
    //     ]);

    //     $server = \App\Models\Server::find($request->server_id);
    //     if (!$server) {
    //         return response()->json(['message' => 'Server not found'], 404);
    //     }

    //     $username = $request->username ?? 'user_' . \Illuminate\Support\Str::random(6);

    //     // ၂။ Protocol ရွေးချယ်ခြင်း
    //     $selectedProtocols = $request->protocols ?? ['vless' => true, 'vmess' => true, 'trojan' => true];
        
    //     $onHold = filter_var($request->on_hold, FILTER_VALIDATE_BOOLEAN);

    //     // ၃။ Marzban Service ကို ခေါ်မယ်
    //     $result = $service->createUser(
    //         $server, 
    //         $username, 
    //         $request->expire_date, 
    //         $request->data_limit, 
    //         $selectedProtocols, 
    //         $request->note,
    //         $onHold
    //     );

    //     if ($result['status']) {
    //         try {
    //             // 🌟 ၄။ Laravel Custom Link အသစ် တည်ဆောက်ခြင်း (Space ပါရင် Error မတက်အောင် urlencode ခံထားတယ်)
    //             $safeServerName = urlencode($server->name);
    //             $customSubLink = url("/vip/{$safeServerName}/{$username}");

    //             // ၅။ Database သိမ်းခြင်း
    //             $vpnUser = \App\Models\VpnUser::create([
    //                 'server_id'        => $server->id,
    //                 'username'         => $username,
    //                 'name'             => $request->name, 
    //                 'status'           => $onHold ? 'disabled' : 'active', 
    //                 'proxies'          => json_encode($selectedProtocols), 
    //                 'expired_at'       => $request->expire_date,
    //                 'data_limit'       => $request->data_limit ? (int) ($request->data_limit * 1024 * 1024 * 1024) : 0, 
    //                 'used_traffic'     => 0, 
    //                 // Database ထဲမှာ Marzban ရဲ့ Original Link သိမ်းထားချင်ရင် သိမ်းထားလို့ရတယ် 
    //                 // ဒါမှမဟုတ် Custom Link ကို သိမ်းချင်ရင် $customSubLink လို့ ပြောင်းလို့ရပါတယ်
    //                 'subscription_url' => $result['subscription_url'], 
    //                 'note'             => $request->note,
    //             ]);

    //             // 🌟 ၆။ Flutter App ဆီကို လင့်ခ်အသစ် လှမ်းပို့ပေးလိုက်ပြီ
    //             return response()->json([
    //                 'status'   => true,
    //                 'username' => $vpnUser->username,
    //                 'link'     => $customSubLink, // 👈 ဒီနေရာမှာ လင့်ခ်အသစ် ပြောင်းထည့်လိုက်တာပါ
    //                 'message'  => 'User created successfully'
    //             ]);

    //         } catch (\Exception $e) {
    //             return response()->json(['status' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
    //         }
    //     }

    //     return response()->json($result, 400);
    // }

    public function create(Request $request, \App\Services\MarzbanService $service)
    {
        // ၁။ Validation 
        $request->validate([
            'name'        => 'nullable|string', 
            'expire_date' => 'nullable|date', 
            'data_limit'  => 'nullable|numeric', 
            'server_id'   => 'required|exists:servers,id',
            'username'    => 'nullable|alpha_dash|unique:vpn_users,username',
            'note'        => 'nullable|string',
            // 🌟 ပြင်ဆင်ချက် ၁: protocols အစား proxies လို့ ပြောင်းစစ်ပါမယ်
            'proxies'     => 'nullable|array', 
            'on_hold'     => 'nullable|boolean' 
        ]);

        $server = \App\Models\Server::find($request->server_id);
        if (!$server) {
            return response()->json(['message' => 'Server not found'], 404);
        }

        $username = $request->username ?? 'user_' . \Illuminate\Support\Str::random(6);

        // 🌟 ပြင်ဆင်ချက် ၂: $request->protocols အစား $request->proxies လို့ ပြောင်းဖမ်းပါမယ်
        $selectedProtocols = $request->proxies ?? ['vless' => true, 'vmess' => true, 'trojan' => true];
        
        $onHold = filter_var($request->on_hold, FILTER_VALIDATE_BOOLEAN);

        // ၃။ Marzban Service ကို ခေါ်မယ်
        $result = $service->createUser(
            $server, 
            $username, 
            $request->expire_date, 
            $request->data_limit, 
            $selectedProtocols, 
            $request->note,
            $onHold
        );

        if ($result['status']) {
            try {
                $safeServerName = urlencode($server->name);
                $customSubLink = url("/vip/{$safeServerName}/{$username}");

                // ၅။ Database သိမ်းခြင်း
                $vpnUser = \App\Models\VpnUser::create([
                    'server_id'        => $server->id,
                    'username'         => $username,
                    'name'             => $request->name, 
                    'status'           => $onHold ? 'disabled' : 'active', 
                    'proxies'          => json_encode($selectedProtocols), 
                    'expired_at'       => $request->expire_date,
                    'data_limit'       => $request->data_limit ? (int) ($request->data_limit * 1024 * 1024 * 1024) : 0, 
                    'used_traffic'     => 0, 
                    'subscription_url' => $result['subscription_url'], 
                    'note'             => $request->note,
                ]);

                return response()->json([
                    'status'   => true,
                    'username' => $vpnUser->username,
                    'link'     => $customSubLink, 
                    'message'  => 'User created successfully'
                ]);

            } catch (\Exception $e) {
                return response()->json(['status' => false, 'message' => 'DB Error: ' . $e->getMessage()], 500);
            }
        }

        return response()->json($result, 400);
    }

    // Flutter Dropdown အတွက် Server List ထုတ်ပေးမယ်
    public function getServers()
    {
        return response()->json(Server::where('is_active', true)->select('id', 'name', 'domain')->get());
    }
}