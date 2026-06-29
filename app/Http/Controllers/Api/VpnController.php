<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Server;
use Illuminate\Http\Request;

class VpnController extends Controller
{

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
            'on_hold'     => 'nullable|boolean',
        ]);

        $server = \App\Models\Server::find($request->server_id);
        if (! $server) {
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
                $customSubLink  = url("/vip/{$safeServerName}/{$username}");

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
                    'message'  => 'User created successfully',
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
