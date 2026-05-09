<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Server;
use App\Models\User;
use App\Models\VpnUser;
use App\Services\MarzbanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    // --- RESELLER MANAGEMENT ---
    public function createReseller(Request $request)
    {
        $request->validate([
            'name'     => 'required',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:6',
            'days'     => 'required|integer',
        ]);

        $user = User::create([
            'name'       => $request->name,
            'email'      => $request->email,
            'password'   => Hash::make($request->password),
            'role'       => 'reseller',
            'expired_at' => now()->addDays($request->days),
            'is_active'  => true,
        ]);

        return response()->json(['message' => 'Reseller created', 'user' => $user]);
    }

    public function renewReseller(Request $request, $id)
    {
        $user      = User::find($id);
        $startDate = now()->greaterThan($user->expired_at) ? now() : $user->expired_at;

        $user->update([
            'expired_at' => $startDate->addDays($request->days),
        ]);

        return response()->json(['message' => 'Renewed successfully', 'new_expiry' => $user->expired_at]);
    }

    public function getResellers()
    {
        $resellers = User::where('role', 'reseller')->orderBy('created_at', 'desc')->get();
        return response()->json($resellers);
    }

    public function updateReseller(Request $request, $id)
    {
        $user = User::find($id);
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $request->validate([
            'name'  => 'required',
            'email' => 'required|email|unique:users,email,' . $id,
            'days'  => 'nullable|integer',
        ]);

        $data = [
            'name'  => $request->name,
            'email' => $request->email,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        if ($request->days) {
            $currentExpire = $user->expired_at && now()->lessThan($user->expired_at)
                ? $user->expired_at
                : now();
            $data['expired_at'] = $currentExpire->addDays($request->days);
        }

        $user->update($data);
        return response()->json(['message' => 'Update Success', 'user' => $user]);
    }

    public function deleteReseller($id)
    {
        $user = User::find($id);
        if ($user) {
            $user->delete();
            return response()->json(['message' => 'Deleted Successfully']);
        }
        return response()->json(['message' => 'User not found'], 404);
    }

    // --- SERVER MANAGEMENT ---
    public function getServers()
    {
        $servers = Server::withCount('vpn_users')
            ->withSum('vpn_users as total_used', 'used_traffic')
            ->get();
        return response()->json($servers);
    }

    public function addServer(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required',
            'ip_address' => 'required',
            'domain'     => 'nullable',
            'username'   => 'required',
            'password'   => 'required',
            'port'       => 'required|integer',
        ]);

        $server   = Server::create($data);
        $cfStatus = "Skipped";

        if (! empty($request->domain)) {
            $zoneId = "5ffaa8d6a2a7d8b881ec3feea602a222";
            $token  = "HhdY1UTCC6tnYnhGkACmb4-LUlSaxqugN9JTGQTt";

            $subdomain = explode('.', $request->domain)[0];

            try {
                $response = Http::timeout(5)->withToken($token)->post("https://api.cloudflare.com/client/v4/zones/{$zoneId}/dns_records", [
                    'type'    => 'A',
                    'name'    => $subdomain,
                    'content' => $request->ip_address,
                    'ttl'     => 1,
                    'proxied' => false,
                    'comment' => "Auto added via App",
                ]);

                if ($response->successful()) {
                    $cfStatus = "DNS Added";
                } else {
                    Log::error("Cloudflare Error: " . $response->body());
                    $cfStatus = "DNS Failed (Check Logs)";
                }
            } catch (\Exception $e) {
                Log::error("Cloudflare Connection Error: " . $e->getMessage());
                $cfStatus = "Connection Error";
            }
        }

        return response()->json([
            'message'    => 'Server Added Successfully',
            'dns_status' => $cfStatus,
            'data'       => $server,
        ]);
    }

    public function updateServer(Request $request, $id)
    {
        $server = Server::find($id);
        $server->update($request->all());
        return response()->json(['message' => 'Server Updated']);
    }

    public function deleteServer($id)
    {
        Server::destroy($id);
        return response()->json(['message' => 'Server Deleted']);
    }

    // --- VPN USER MANAGEMENT ---
    public function getVpnUsers(Request $request)
    {
        $query = VpnUser::with('server');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('username', 'LIKE', "%{$search}%")
                    ->orWhere('note', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('serverId')) {
            $query->where('server_id', $request->serverId);
        }

        $sort = $request->query('sort', 'newest');
        switch ($sort) {
            case 'newest':
                $query->latest();
                break;
            case 'expired':
                $query->orderByRaw('expired_at IS NULL, expired_at ASC');
                break;
            case 'high_data':
                $query->orderByRaw('CAST(used_traffic AS UNSIGNED) DESC');
                break;
            default:
                $query->latest();
                break;
        }

        $users = $query->paginate(20);
        return response()->json($users);
    }

    // 🌟 ဤအပိုင်းကို အဓိက ပြင်ဆင်ထားပါသည် (Sync Error ဖြေရှင်းချက်)
    public function syncUsers()
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        try {
            $servers     = Server::where('is_active', true)->get();
            $marzban     = new MarzbanService();
            $totalSynced = 0;

            foreach ($servers as $server) {
                $marzbanUsers = $marzban->fetchUsersFromPanel($server);

                if (! empty($marzbanUsers)) {
                    foreach ($marzbanUsers as $u) {

                        // Link Logic
                        $protocol   = $server->port == 443 ? 'https' : 'http';
                        $domainOrIp = $server->domain ?? $server->ip_address;
                        $subLink    = $u['subscription_url'] ?? "";

                        if (empty($subLink)) {
                            $path    = $server->sub_path ?? 'sub';
                            $subLink = "{$protocol}://{$domainOrIp}/{$path}/{$u['token']}";
                        } else if ($server->domain) {
                            $subLink = str_replace(['localhost', '127.0.0.1', $server->ip_address], $server->domain, $subLink);
                        }

                        // Date Logic
                        $expireDate = null;
                        if (! empty($u['expire']) && $u['expire'] > 0) {
                            $expireDate = date('Y-m-d H:i:s', $u['expire']);
                        }

                        // Traffic & Data Limit Fix
                        $limit = isset($u['data_limit']) ? (int) $u['data_limit'] : 0;
                        $used  = isset($u['used_traffic']) ? (int) $u['used_traffic'] : 0;

                        // Proxies Data Format Fix (Array ကို JSON String ပြောင်းသိမ်းမည်)
                        $proxiesData = isset($u['proxies']) ? json_encode($u['proxies']) : null;

                        VpnUser::updateOrCreate(
                            [
                                'username'  => $u['username'],
                                'server_id' => $server->id,
                            ],
                            [
                                'status'           => $u['status'],
                                'expired_at'       => $expireDate,
                                'data_limit'       => $limit,
                                'used_traffic'     => $used,
                                'note'             => $u['note'] ?? null,
                                'subscription_url' => $subLink,
                                'proxies'          => $proxiesData, // 👈 ပြင်ထားသည်
                                'updated_at'       => now(),        // 👈 Update လုပ်တဲ့အချိန် မှတ်မည်
                            ]
                        );
                        $totalSynced++;
                    }
                }
            }
            return response()->json(['success' => true, 'message' => "Synced {$totalSynced} users successfully!"]);

        } catch (\Exception $e) {
            Log::error("Sync Error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // public function deleteVpnUser($id, MarzbanService $service)
    // {
    //     $vpnUser = VpnUser::find($id);
    //     if ($vpnUser) {
    //         $server = Server::find($vpnUser->server_id);
    //         if ($server) {
    //             $service->deleteUser($server, $vpnUser->username);
    //         }
    //         $vpnUser->delete();
    //     }
    //     return response()->json(['message' => 'User Deleted']);
    // }

    public function deleteVpnUser($id, MarzbanService $service)
{
    $vpnUser = VpnUser::find($id);
    
    // DB ထဲမှာ User မရှိရင်
    if (!$vpnUser) {
        return response()->json(['message' => 'User not found'], 404);
    }

    $server = Server::find($vpnUser->server_id);
    
    if ($server) {
        // Server ဆီကနေ အရင်ဖျက်မယ်
        $isDeletedOnServer = $service->deleteUser($server, $vpnUser->username);
        
        // Server ပေါ်မှာ ဖျက်လို့ မအောင်မြင်ရင် Error ပြန်ပြမယ် (DB ထဲက မဖျက်သေးဘူး)
        if (!$isDeletedOnServer) {
            return response()->json([
                'message' => 'Failed to delete user on Marzban server. Check laravel.log for details.'
            ], 500);
        }
    }

    // Server ပေါ်မှာ အောင်မြင်စွာ ဖျက်နိုင်ခဲ့ပြီ (သို့) Server မရှိတော့ဘူး ဆိုမှ DB ကနေ ဖျက်မယ်
    $vpnUser->delete();

    return response()->json(['message' => 'User successfully deleted from both Server and Database']);
}

    // public function updateVpnUser(Request $request, $id, MarzbanService $service)
    // {
    //     $request->validate([
    //         'name'        => 'nullable|string', // 👈 Validation တိုးပါ
    //         'expire_date' => 'nullable|date',
    //         'data_limit'  => 'nullable|numeric',
    //         'note'        => 'nullable|string',
    //         'proxies'     => 'required|array',
    //         'status'      => 'required|string',
    //     ]);

    //     if ($request->username && $request->server_id) {
    //         $server   = Server::find($request->server_id);
    //         $username = $request->username;
    //     } else {
    //         $vpnUser = VpnUser::find($id);
    //         if (! $vpnUser) {
    //             return response()->json(['message' => 'User not found'], 404);
    //         }
    //         $server   = Server::find($vpnUser->server_id);
    //         $username = $vpnUser->username;
    //     }

    //     if (! $server) {
    //         return response()->json(['message' => 'Server not found'], 404);
    //     }

    //     $success = $service->updateUser(
    //         $server,
    //         $username,
    //         $request->expire_date,
    //         $request->data_limit,
    //         $request->proxies,
    //         $request->note,
    //         $request->status
    //     );

    //     if ($success) {
    //         if (isset($vpnUser)) {
    //             $vpnUser->name       = $request->name; // 👈 ဒီစာကြောင်း ထပ်တိုးပါ
    //             $vpnUser->note       = $request->note;
    //             $vpnUser->expired_at = $request->expire_date;
    //             $vpnUser->save();
    //         }
    //         return response()->json(['message' => 'User Updated Successfully']);
    //     }

    //     return response()->json(['message' => 'Failed to update on Marzban'], 500);
    // }

    public function updateVpnUser(Request $request, $id, MarzbanService $service)
    {
        $request->validate([
            'name'        => 'nullable|string',
            'expire_date' => 'nullable|date',
            'data_limit'  => 'nullable|numeric',
            'note'        => 'nullable|string',
            'proxies'     => 'required|array',
            'status'      => 'required|string',
        ]);

        // ၁။ Local Database ကနေ User ကို အမြဲတမ်း အရင်ရှာပါမယ်
        $vpnUser = VpnUser::find($id);
        if (! $vpnUser) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // ၂။ Server ကို ရှာပါမယ်
        $server_id = $request->server_id ?? $vpnUser->server_id;
        $server    = Server::find($server_id);

        if (! $server) {
            return response()->json(['message' => 'Server not found'], 404);
        }

        $username = $request->username ?? $vpnUser->username;

        // ၃။ Marzban ဘက်ကို အရင် Update လှမ်းလုပ်ပါမယ်
        $success = $service->updateUser(
            $server,
            $username,
            $request->expire_date,
            $request->data_limit,
            $request->proxies,
            $request->note,
            $request->status
        );

        // ၄။ Marzban မှာ အောင်မြင်သွားရင် Local DB ကို သေချာပေါက် Update လုပ်ပါမယ်
        if ($success) {
            $vpnUser->name       = $request->name; // 👈 အခုဆို သေချာပေါက် ဝင်သွားပါပြီ
            $vpnUser->note       = $request->note;
            $vpnUser->expired_at = $request->expire_date;

            // လိုအပ်ရင် ကျန်တဲ့ Data တွေပါ Local DB မှာ Update ဖြစ်အောင် ထည့်ပေးထားပါတယ်
            $vpnUser->data_limit = $request->data_limit ? ($request->data_limit * 1024 * 1024 * 1024) : 0;
            $vpnUser->status     = $request->status;
            $vpnUser->proxies    = json_encode($request->proxies);

            $vpnUser->save(); // Database ထဲ သိမ်းမည်

            return response()->json(['message' => 'User Updated Successfully']);
        }

        return response()->json(['message' => 'Failed to update on Marzban'], 500);
    }

    // --- SETTINGS MANAGEMENT ---
    public function getSettings(Request $request, MarzbanService $service)
    {
        $request->validate(['server_id' => 'required|exists:servers,id']);
        $server = Server::find($request->server_id);

        $config = $service->getCoreConfig($server);
        return response()->json(['config' => $config]);
    }

    public function updateSettings(Request $request, MarzbanService $service)
    {
        $request->validate([
            'server_id' => 'required|exists:servers,id',
            'config'    => 'required|array',
        ]);

        $server  = Server::find($request->server_id);
        $success = $service->updateCoreConfig($server, $request->config);

        if ($success) {
            return response()->json(['message' => 'Core Config Updated! Server Restarting...']);
        }
        return response()->json(['message' => 'Failed to update config'], 500);
    }

    // public function updateHost(Request $request, $id)
    // {
    //     $request->validate([
    //         'remark'  => 'required|string',
    //         'address' => 'required|string',
    //         'sni'     => 'nullable|string',
    //         'host'    => 'nullable|string',
    //     ]);

    //     $server  = Server::findOrFail($id);
    //     $marzban = new MarzbanService();

    //     $result = $marzban->addHost($server, [
    //         'remark'  => $request->remark,
    //         'address' => $request->address,
    //         'sni'     => $request->sni ?? $request->address,
    //         'host'    => $request->host ?? $request->address,
    //     ]);

    //     if ($result['status']) {
    //         $server->update(['domain' => $request->address]);
    //         return response()->json(['message' => 'Host Settings Updated!']);
    //     } else {
    //         return response()->json(['message' => 'Failed', 'error' => $result['message']], 500);
    //     }
    // }

    public function updateHost(Request $request, $id)
    {
        $request->validate([
            'remark'  => 'required|string',
            'address' => 'required|string',
            'sni'     => 'nullable|string',
            'host'    => 'nullable|string',
        ]);

        $server  = \App\Models\Server::findOrFail($id);
        $marzban = new \App\Services\MarzbanService();

        // {SERVER_IP} ဖြစ်နေရင် Marzban ဆီပို့ဖို့ IP အစစ်ကို ပြောင်းယူမယ်
        $actualAddress = ($request->address === '{SERVER_IP}') ? $server->ip_address : $request->address;

        // 🌟 Marzban ဆီကိုပဲ Host အသစ် သွားထည့်မယ်
        $result = $marzban->addHost($server, [
            'remark'  => $request->remark,
            'address' => $actualAddress,
            'sni'     => $request->sni ?? "yahoo.com", // ဒီမှာလည်း ကာကွယ်ထားလို့ ရပါတယ်
            'host'    => $request->host ?? $actualAddress,
        ]);

        if ($result['status']) {
            // 🌟 🌟 🌟 အဓိက ပြင်ဆင်ချက် 🌟 🌟 🌟
            // အရင်က ဒီနေရာမှာ $server->update(['domain' => $request->address]); လို့ ရေးထားတာ ရှိနေလို့ ငြိတာပါ။
            // အခု အဲ့ဒီ Code ကို လုံးဝ ဖယ်ထုတ်လိုက်ပါပြီ။
            // ဒါကြောင့် Host ကို ဘယ်လောက်ပဲ ပြင်ပြင် Database ထဲက Edit Server Domain ကို လုံးဝ (လုံးဝ) သွားမထိတော့ပါဘူး။

            return response()->json(['message' => 'Host Settings Updated Successfully!']);
        } else {
            return response()->json(['message' => 'Failed to update Host', 'error' => $result['message']], 500);
        }
    }

    // public function getHostSettings($id)
    // {
    //     $server  = Server::findOrFail($id);
    //     $marzban = new MarzbanService();
    //     $hostData = $marzban->getHost($server);

    //     if ($hostData) {
    //         return response()->json([
    //             'found' => true,
    //             'data'  => $hostData,
    //         ]);
    //     } else {
    //         return response()->json([
    //             'found' => false,
    //             'data'  => [
    //                 'remark'  => "Default Host",
    //                 'address' => "{SERVER_IP}",
    //                 'sni'     => $server->domain ?? $server->ip_address,
    //                 'host'    => $server->domain ?? $server->ip_address,
    //                 'port'    => $server->port,
    //             ],
    //         ]);
    //     }
    // }

    public function getHostSettings($id)
    {
        $server   = \App\Models\Server::findOrFail($id);
        $marzban  = new \App\Services\MarzbanService();
        $hostData = $marzban->getHost($server);

        if ($hostData) {
            // 🌟 🌟 🌟 အဓိက ပြင်ဆင်ချက် 🌟 🌟 🌟
            // Marzban က ပြန်ပေးတဲ့ Address ဟာ ဆာဗာ IP အစစ် ဖြစ်နေရင်၊
            // App မှာ {SERVER_IP} လို့ မှန်မှန်ကန်ကန် ပြန်ပေါ်အောင် ပြောင်းပေးမယ်
            if (isset($hostData['address']) && $hostData['address'] === $server->ip_address) {
                $hostData['address'] = '{SERVER_IP}';
            }
            if (isset($hostData['sni']) && $hostData['sni'] === $server->ip_address) {
                $hostData['sni'] = '{SERVER_IP}';
            }
            if (isset($hostData['host']) && $hostData['host'] === $server->ip_address) {
                $hostData['host'] = '{SERVER_IP}';
            }

            return response()->json([
                'found' => true,
                'data'  => $hostData,
            ]);
        } else {
            // Marzban မှာ ဘာမှ မရှိသေးရင် အလွတ် (Default) ပြန်ပို့မယ်
            return response()->json([
                'found' => false,
                'data'  => [
                    'remark'  => "Default Host",
                    'address' => "{SERVER_IP}",
                    'sni'     => "{SERVER_IP}", // 👈 SNI တွေ Host တွေကိုပါ {SERVER_IP} လို့ ထားလိုက်ရင် ပိုသေချာပါတယ်
                    'host'    => "{SERVER_IP}",
                    'port'    => $server->port,
                ],
            ]);
        }
    }

    // Reset User Traffic (GB ပြန်စရန်)
    public function resetUserTraffic($id, \App\Services\MarzbanService $service)
    {
        $vpnUser = \App\Models\VpnUser::find($id);

        if (! $vpnUser) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $server = \App\Models\Server::find($vpnUser->server_id);

        if (! $server) {
            return response()->json(['message' => 'Server not found'], 404);
        }

        // Marzban ဘက်မှာ Reset လုပ်မယ်
        $success = $service->resetUserDataUsage($server, $vpnUser->username);

        if ($success) {
            // Local DB မှာပါ Traffic ကို 0 ပြန်ထားမယ်
            $vpnUser->update(['used_traffic' => 0]);
            return response()->json(['message' => 'Traffic reset successfully!']);
        }

        return response()->json(['message' => 'Failed to reset traffic on server'], 500);
    }

    public function getSystemStats($id, \App\Services\MarzbanService $service)
    {
        $server = \App\Models\Server::find($id);
        if (! $server) {
            return response()->json(['message' => 'Server not found'], 404);
        }

        $stats = $service->getSystemStats($server);
        if ($stats) {
            return response()->json(['status' => true, 'data' => $stats]);
        }
        return response()->json(['status' => false, 'message' => 'Failed to fetch stats'], 500);
    }

    // 🌟 Marzban ဆာဗာအသစ်ထဲကို Laravel Database ထဲက User တွေ အကုန်ပြန်သွင်းပေးမယ့် Function
    public function restoreServerUsers($serverId)
    {
        $server         = \App\Models\Server::findOrFail($serverId);
        $users          = \App\Models\VpnUser::where('server_id', $serverId)->get();
        $marzbanService = new \App\Services\MarzbanService();

        $successCount = 0;
        $failedCount  = 0;

      

        foreach ($users as $user) {
            
            // 🌟 ၁။ မူရင်း Function အဟောင်း နားလည်တဲ့ အသေးစာလုံးလေးတွေပဲ ပြန်ပို့ပါမယ်
            $protocols = [
                'vless'  => true,
                'vmess'  => true,
                'trojan' => true
            ];

            // 🌟 🌟 🌟 ၂။ အရေးကြီးဆုံး ပြင်ဆင်ချက် 🌟 🌟 🌟
            // Database ထဲမှာ Bytes (ဂဏန်းအကြီးကြီး) နဲ့ မှတ်ထားတာကို 
            // မူရင်း Function အဟောင်းအတွက် GB ဂဏန်းလေး ပြန်ဖြစ်အောင် စားပေးလိုက်ပါပြီ။
            $dataLimitGB = $user->data_limit > 0 ? ($user->data_limit / (1024 * 1024 * 1024)) : 0;
// $dataLimitGB = $user->data_limit > 0 ? intval(round($user->data_limit / (1024 * 1024 * 1024))) : 0;
            // ၃။ Status ကို စစ်မယ်
            $onHold = ($user->status === 'disabled');

            // ၄။ အစ်ကို့ရဲ့ မူရင်း Marzban Service ကို လှမ်းခေါ်ပါမယ်
            $result = $marzbanService->createUser(
                $server,
                $user->username,
                $user->expired_at,
                $dataLimitGB, // 👈 ဒီမှာ Bytes မဟုတ်တော့ဘဲ GB ပြောင်းပြီး ပို့လိုက်ပါပြီ
                $protocols,
                $user->note,
                $onHold
            );

            if ($result['status']) {
                $user->update([
                    'subscription_url' => $result['subscription_url'],
                ]);
                $successCount++;
            } else {
                $failedCount++;
                \Illuminate\Support\Facades\Log::error("Failed to restore user {$user->username}: " . json_encode($result));
            }
        }

        return response()->json([
            'message' => "Restore Complete!",
            'success' => $successCount,
            'failed'  => $failedCount,
            'total'   => $users->count(),
        ]);
    }

//    public function restoreServerUsers($serverId)
//     {
//         $server         = \App\Models\Server::findOrFail($serverId);
//         $users          = \App\Models\VpnUser::where('server_id', $serverId)->get();
//         $marzbanService = new \App\Services\MarzbanService();

//         $successCount = 0;
//         $failedCount  = 0;

//         foreach ($users as $user) {
            
//             $protocols = [
//                 'vless'  => true,
//                 'vmess'  => true,
//                 'trojan' => true
//             ];

//             // 🌟 🌟 🌟 အဖြေမှန် 🌟 🌟 🌟
//             // ဘာနဲ့မှ စားစရာမလိုတော့ပါဘူး။ Database ထဲက 50 ဆိုရင် 50 အတိုင်းပဲ ယူပါမယ်။
//             // Service ထဲရောက်မှ သူဟာသူ (1024*1024*1024) နဲ့မြှောက်ပြီး Bytes Auto ပြောင်းပေးသွားပါလိမ့်မယ်။
//             $dataLimitGB = $user->data_limit > 0 ? (float) $user->data_limit : 0;

//             $onHold = ($user->status === 'disabled');

//             $result = $marzbanService->createUser(
//                 $server,
//                 $user->username,
//                 $user->expired_at,
//                 $dataLimitGB, // 👈 ပြင်ထားတာကို ပို့ပါမယ်
//                 $protocols,
//                 $user->note,
//                 $onHold
//             );

//             if ($result['status']) {
//                 $user->update([
//                     'subscription_url' => $result['subscription_url'],
//                 ]);
//                 $successCount++;
//             } else {
//                 $failedCount++;
//                 \Illuminate\Support\Facades\Log::error("Failed to restore user {$user->username}: " . json_encode($result));
//             }
//         }

//         return response()->json([
//             'message' => "Restore Complete!",
//             'success' => $successCount,
//             'failed'  => $failedCount,
//             'total'   => $users->count(),
//         ]);
//     }
}
