<?php
namespace App\Services;

use App\Models\Server;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MarzbanService
{
    // --- 💡 Helper Function: Base URL ကို သေချာတည်ဆောက်ရန် ---
    private function getBaseUrl(Server $server)
    {
        $protocol = $server->port == 443 ? 'https' : 'http';
        $host     = $server->domain ? $server->domain : $server->ip_address;

        // Port 80 သို့ 443 ဆိုရင် Port နံပါတ်ကို URL မှာ ထည့်မရေးပါဘူး
        if ($server->port == 80 || $server->port == 443) {
            return "{$protocol}://{$host}";
        }

        return "{$protocol}://{$host}:{$server->port}";
    }

    private function getToken(Server $server)
    {
        // Token ယူတဲ့အချိန်မှာတော့ IP ကို တိုက်ရိုက်သုံးတာ အကောင်းဆုံးပါပဲ
        // (Domain မှာ Cloudflare ခံထားရင် Error တက်တတ်လို့ပါ)
        $protocol = $server->port == 443 ? 'https' : 'http';
        $baseUrl  = "{$protocol}://{$server->ip_address}:{$server->port}";

        try {
            $response = Http::timeout(10)->withoutVerifying()->asForm()->post("{$baseUrl}/api/admin/token", [
                'username' => $server->username,
                'password' => $server->password,
            ]);

            if ($response->successful()) {
                return $response->json()['access_token'];
            }

            Log::error("Marzban Login Failed for {$server->name}: " . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error("Marzban Connection Error for {$server->name}: " . $e->getMessage());
            return null;
        }
    }

    // 1. Create User
    public function createUser(Server $server, $username, $expireDate, $dataLimitGB, $selectedProtocols, $note = null, $onHold = false)
    {
        $baseUrl = $this->getBaseUrl($server);

        $token = $this->getToken($server);
        if (! $token) {
            return ['status' => false, 'message' => "Login Failed on {$server->name}"];
        }

        $proxies  = [];
        $inbounds = [];

        if (! empty($selectedProtocols['vless'])) {
            $proxies['vless']  = ['flow' => 'xtls-rprx-vision'];
            $inbounds['vless'] = ['VLESS_REALITY'];
        }

        if (! empty($selectedProtocols['vmess'])) {
            $proxies['vmess']  = (object) [];
            $inbounds['vmess'] = ['VMESS_TCP'];
        }

        if (! empty($selectedProtocols['trojan'])) {
            $proxies['trojan']  = (object) [];
            $inbounds['trojan'] = ['TROJAN_TCP'];
        }

        $limitBytes      = $dataLimitGB ? ($dataLimitGB * 1024 * 1024 * 1024) : 0;
        $expireTimestamp = $expireDate ? strtotime($expireDate) : 0;

        $response = Http::withoutVerifying()->withToken($token)->post("{$baseUrl}/api/user", [
            'username'   => $username,
            'proxies'    => $proxies,
            'inbounds'   => $inbounds,
            'expire'     => $expireTimestamp,
            'data_limit' => $limitBytes,
            'status'     => $onHold ? 'disabled' : 'active',
            'note'       => $note,
            'sub_title'  => 'AK TECH VPN',
        ]);

        if ($response->successful()) {
            $data          = $response->json();
            $marzbanRawUrl = $data['subscription_url'] ?? "";

            // Link ပြန်ဆက်တဲ့အပိုင်း
            // if (! empty($marzbanRawUrl) && ! str_starts_with($marzbanRawUrl, 'https')) {
            //     $marzbanRawUrl = $baseUrl . '/' . ltrim($marzbanRawUrl, '/');
            // }

            // Link ပြန်ဆက်တဲ့အပိုင်း
            if (! empty($marzbanRawUrl) && ! str_starts_with($marzbanRawUrl, 'http')) {
                $marzbanRawUrl = $baseUrl . '/' . ltrim($marzbanRawUrl, '/');
            }

// http:// နဲ့ လာခဲ့ရင် https:// သို့ ပြောင်းပေးရန်
            if (str_starts_with($marzbanRawUrl, 'http://')) {
                $marzbanRawUrl = str_replace('http://', 'https://', $marzbanRawUrl);
            }
            return [
                'status'           => true,
                'username'         => $username,
                'subscription_url' => $marzbanRawUrl,
                'data'             => $data,
            ];
        }

        return ['status' => false, 'message' => $response->body()];
    }

    // 2. Delete User
    // public function deleteUser(Server $server, $username)
    // {
    //     $baseUrl = $this->getBaseUrl($server);
    //     $token   = $this->getToken($server);

    //     if ($token) {
    //         Http::withoutVerifying()->withToken($token)->delete("{$baseUrl}/api/user/{$username}");
    //     }
    // }

    public function deleteUser(Server $server, $username)
    {
        $baseUrl = $this->getBaseUrl($server);
        $token   = $this->getToken($server);

        // Token မရှိရင် တန်းပြီး အမှားပြန်ပြမယ်
        if (! $token) {
            Log::error("Marzban Delete User Error: Token not found for Server ID {$server->id}");
            return false;
        }

        try {
            // API ကို လှမ်းခေါ်မယ်
            $response = Http::withoutVerifying()
                ->withToken($token)
                ->delete("{$baseUrl}/api/user/{$username}");

            // အောင်မြင်ရင် (Status 200 or 20x)
            if ($response->successful()) {
                Log::info("Marzban User Deleted Successfully: {$username}");
                return true;
            }

            // 404 ဖြစ်နေရင် Server ပေါ်မှာ User မရှိတော့ဘူးလို့ ယူဆနိုင်တယ် (ဒါလည်း အောင်မြင်တယ်လို့ ယူဆလို့ရတယ်)
            if ($response->status() === 404) {
                Log::warning("Marzban User Already Deleted or Not Found: {$username}");
                return true;
            }

            // အခြား Error တွေဆိုရင် (ဥပမာ 401 Unauthorized, 500 Server Error)
            Log::error("Marzban Delete User Failed: {$username} | Status: {$response->status()} | Body: {$response->body()}");
            return false;

        } catch (\Exception $e) {
            Log::error("Marzban API Exception: " . $e->getMessage());
            return false;
        }
    }

    // 3. Update User
    public function updateUser(Server $server, $username, $expireDate, $dataLimitGB, $selectedProtocols, $note, $status)
    {
        $baseUrl = $this->getBaseUrl($server);
        $token   = $this->getToken($server);
        if (! $token) {
            return false;
        }

        $proxies  = [];
        $inbounds = [];

        if (! empty($selectedProtocols['vless'])) {
            $proxies['vless']  = ['flow' => 'xtls-rprx-vision'];
            $inbounds['vless'] = ['VLESS_REALITY'];
        }
        if (! empty($selectedProtocols['vmess'])) {
            $proxies['vmess']  = (object) [];
            $inbounds['vmess'] = ['VMESS_TCP'];
        }
        if (! empty($selectedProtocols['trojan'])) {
            $proxies['trojan']  = (object) [];
            $inbounds['trojan'] = ['TROJAN_TCP'];
        }

        $limitBytes      = $dataLimitGB ? ($dataLimitGB * 1024 * 1024 * 1024) : 0;
        $expireTimestamp = $expireDate ? strtotime($expireDate) : 0;

        $response = Http::withoutVerifying()->withToken($token)->put("{$baseUrl}/api/user/{$username}", [
            'proxies'    => $proxies,
            'inbounds'   => $inbounds,
            'expire'     => $expireTimestamp,
            'data_limit' => $limitBytes,
            'note'       => $note,
            'status'     => $status,
            'sub_title'  => 'AK TECH VPN',
        ]);

        return $response->successful();
    }

    // 4. Get All Users
    public function getAllUsers(Server $server)
    {
        $baseUrl = $this->getBaseUrl($server);
        $token   = $this->getToken($server);
        if (! $token) {
            return [];
        }

        try {
            $response = Http::timeout(5)->withoutVerifying()->withToken($token)->get("{$baseUrl}/api/users");
            return $response->successful() ? $response->json()['users'] : [];
        } catch (\Exception $e) {
            return [];
        }
    }

    // 5. Get Core Config
    public function getCoreConfig(Server $server)
    {
        $baseUrl = $this->getBaseUrl($server);
        $token   = $this->getToken($server);
        if (! $token) {
            return null;
        }

        $response = Http::withoutVerifying()->withToken($token)->get("{$baseUrl}/api/core/config");
        return $response->json();
    }

    // 6. Update Core Config
    // public function updateCoreConfig(Server $server, $newConfig)
    // {
    //     $baseUrl = $this->getBaseUrl($server);
    //     $token = $this->getToken($server);
    //     if (! $token) return false;

    //     $response = Http::withoutVerifying()->withToken($token)->put("{$baseUrl}/api/core/config", $newConfig);
    //     return $response->successful();
    // }

    // 6. Update Core Config
    public function updateCoreConfig(Server $server, $newConfig)
    {
        $protocol   = $server->port == 443 ? 'https' : 'http';
        $apiBaseUrl = "{$protocol}://{$server->ip_address}:{$server->port}";

        $token = $this->getToken($server);
        if (! $token) {
            return false;
        }

        // 🌟 အဓိက ပြင်ဆင်ချက်: Laravel က ရောထည့်တတ်တဲ့ id တွေကို ဖယ်ထုတ်ပစ်မယ်
        $cleanConfig = $newConfig;
        unset($cleanConfig['id'], $cleanConfig['server_id'], $cleanConfig['server']);

        // Marzban ဆီကို သန့်စင်ပြီးသား Config ပဲ လှမ်းပို့မယ်
        $response = Http::withoutVerifying()->withToken($token)->put("{$apiBaseUrl}/api/core/config", $cleanConfig);

        // အကယ်၍ Marzban က ဆက်ပယ်ချနေသေးရင် တကယ့် Error အစစ်ကို သိရအောင် Log ထဲ မှတ်ထားမယ်
        if (! $response->successful()) {
            \Illuminate\Support\Facades\Log::error("Marzban Xray Core Update Error: " . $response->body());
        }

        return $response->successful();
    }

    // 5. Get Core Config
    // public function getCoreConfig(Server $server)
    // {
    //     // 🌟 Domain အစား IP နဲ့ Port ကို တိုက်ရိုက်သုံးမှ Error မတက်မှာပါ
    //     $protocol = $server->port == 443 ? 'https' : 'http';
    //     $apiBaseUrl = "{$protocol}://{$server->ip_address}:{$server->port}";

    //     $token = $this->getToken($server);
    //     if (! $token) return null;

    //     try {
    //         $response = Http::timeout(10)->withoutVerifying()->withToken($token)->get("{$apiBaseUrl}/api/core/config");
    //         return $response->successful() ? $response->json() : null;
    //     } catch (\Exception $e) {
    //         Log::error("Get Core Config Error: " . $e->getMessage());
    //         return null;
    //     }
    // }

    // // 6. Update Core Config
    // public function updateCoreConfig(Server $server, $newConfig)
    // {
    //     // 🌟 Save တဲ့အချိန်မှာလည်း IP နဲ့ Port ကိုပဲ တိုက်ရိုက်သုံးပါမယ်
    //     $protocol = $server->port == 443 ? 'https' : 'http';
    //     $apiBaseUrl = "{$protocol}://{$server->ip_address}:{$server->port}";

    //     $token = $this->getToken($server);
    //     if (! $token) return false;

    //     $response = Http::withoutVerifying()->withToken($token)->put("{$apiBaseUrl}/api/core/config", $newConfig);
    //     return $response->successful();
    // }

    // 🌟 7. Add/Update Host (Domain Masking) - Error တက်နေသောအပိုင်း ပြင်ဆင်ချက်
    // 🌟 7. Update Host (Domain Masking) - Error Fixed
    public function addHost($server, $data)
    {
        $protocol   = $server->port == 443 ? 'https' : 'http';
        $apiBaseUrl = "{$protocol}://{$server->ip_address}:{$server->port}";

        $token = $this->getToken($server);
        if (! $token) {
            return ['status' => false, 'message' => 'Auth Failed'];
        }

        try {
            // ၁။ Marzban မှာ လက်ရှိသုံးနေတဲ့ Config Tag တွေကို အရင်လှမ်းယူမယ်
            $existingHosts = \Illuminate\Support\Facades\Http::withoutVerifying()->withToken($token)->get("{$apiBaseUrl}/api/hosts");

            if (! $existingHosts->successful()) {
                return ['status' => false, 'message' => 'Failed to fetch tags'];
            }

            // Marzban က လက်ခံနိုင်တဲ့ Tag အုပ်စု (ဥပမာ: VLESS_REALITY, VMESS_TCP)
            $hostsMap = $existingHosts->json();

            // ၂။ အသစ်ထည့်မယ့် Data ကို Marzban နားလည်တဲ့ Format ဖြစ်အောင် ပြင်ဆင်မယ်
            // $newHostData = [
            //     "remark"           => $data['remark'] ?? 'Auto Host',
            //     "address"          => $data['address'],
            //     "sni"              => $data['sni'] ?? $data['address'],
            //     "host"             => $data['host'] ?? $data['address'],
            //     "security"         => "inbound_default",
            //     "alpn"             => "",
            //     "fingerprint"      => "",
            //     "allow_insecure"   => false,
            //     "is_disabled"      => false,
            //     "mux_enable"       => false,
            //     "fragment_setting" => null,
            //     "noise_setting"    => null,
            // ];

            // $newHostData = [
            //     "remark"           => $data['remark'] ?? 'Auto Host',
            //     "address"          => $data['address'], // ဒါက IP ဖြစ်ရပါမယ်

            //     // 🌟 ဒီမှာ ဘာမှမစစ်တော့ဘဲ yahoo.com လို့ အသေရိုက်ထည့်လိုက်ပါ
            //     "sni"              => "yahoo.com",
            //     "host"             => "yahoo.com",

            //     "security"         => "inbound_default",
            //     "alpn"             => "",
            //     "fingerprint"      => "",
            //     "allow_insecure"   => false,
            //     "is_disabled"      => false,
            //     "mux_enable"       => false,
            //     "fragment_setting" => null,
            //     "noise_setting"    => null,
            // ];

            // နေရာ - app/Services/MarzbanService.php ထဲက addHost() Function ထဲမှာပါ
            // $newHostData = [
            //     "remark"           => $data['remark'] ?? 'Auto Host',
            //     "address"          => $data['address'], // 👈 ဒီနေရာမှာ 103.x.x.x ဆိုတဲ့ IP အစစ် ဝင်သွားပါမယ်
            //     "sni"              => !empty($data['sni']) ? $data['sni'] : "yahoo.com", // 👈 SNI အလွတ်ဖြစ်နေရင် yahoo.com Auto ယူမယ်
            //     "host"             => !empty($data['host']) ? $data['host'] : "yahoo.com",
            //     "security"         => "inbound_default",
            //     "alpn"             => "",
            //     "fingerprint"      => "",
            //     "allow_insecure"   => false,
            //     "is_disabled"      => false,
            //     "mux_enable"       => false,
            //     "fragment_setting" => null,
            //     "noise_setting"    => null,
            // ];

            $newHostData = [
                "remark"           => $data['remark'] ?? 'Auto Host',
                "address"          => $data['address'],
                // 🌟 SNI ကို ဘာလာလာ yahoo.com လို့ပဲ အသေယူပါတော့မယ်
                "sni"              => "yahoo.com",
                "host"             => ! empty($data['host']) ? $data['host'] : "yahoo.com",
                "security"         => "inbound_default",
                "alpn"             => "",
                "fingerprint"      => "",
                "allow_insecure"   => false,
                "is_disabled"      => false,
                "mux_enable"       => false,
                "fragment_setting" => null,
                "noise_setting"    => null,
            ];

            // ၃။ Marzban ရဲ့ Tag တိုင်းမှာ Host အသစ်ကို အစားထိုးထည့်မယ် (Array အနေနဲ့)
            $updatedHostsMap = [];
            foreach ($hostsMap as $tag => $hostsList) {
                // ရှိပြီးသား Tag တိုင်းအတွက် Host ကို ပြောင်းပေးမယ်
                $updatedHostsMap[$tag] = [$newHostData];
            }

            // ၄။ အားလုံးပေါင်းပြီး Marzban ဆီကို Data ပြန်ပို့မယ် (PUT)
            $response = \Illuminate\Support\Facades\Http::withoutVerifying()
                ->withToken($token)
                ->put("{$apiBaseUrl}/api/hosts", $updatedHostsMap);

            return [
                'status'  => $response->successful(),
                'data'    => $response->json(),
                'message' => $response->body(),
            ];

        } catch (\Exception $e) {
            return ['status' => false, 'message' => $e->getMessage()];
        }
    }

    // 🌟 8. Get Host - Error တက်နေသောအပိုင်း ပြင်ဆင်ချက်
    public function getHost($server)
    {
        // IP နဲ့ Port တိုက်ရိုက်သုံးမှ API သေချာမိပါမယ်
        $protocol   = $server->port == 443 ? 'https' : 'http';
        $apiBaseUrl = "{$protocol}://{$server->ip_address}:{$server->port}";

        $token = $this->getToken($server);
        if (! $token) {
            return null;
        }

        try {
            $response = Http::timeout(5)->withoutVerifying()->withToken($token)->get("{$apiBaseUrl}/api/hosts");

            if ($response->successful()) {
                $data = $response->json();
                foreach ($data as $tag => $hostsList) {
                    if (is_array($hostsList) && count($hostsList) > 0) {
                        return $hostsList[0]; // ပထမဆုံး Host Setting ကို ပြန်ပေးမယ်
                    }
                }
            }
            return null;

        } catch (\Exception $e) {
            Log::error("GetHost Error: " . $e->getMessage());
            return null;
        }
    }

    // public function getHost($id)
    // {
    //     $server = \App\Models\Server::findOrFail($id);
    //     $marzban = new \App\Services\MarzbanService();

    //     // ၁။ Marzban ဆီကနေ လက်ရှိ Host Data ကို လှမ်းယူမယ်
    //     $host = $marzban->getHost($server);

    //     if ($host) {
    //         // 🌟 🌟 🌟 အဓိက ပြင်ဆင်ချက် 🌟 🌟 🌟
    //         // တကယ်လို့ Marzban ထဲက Address ဟာ Server IP အစစ် (103.x.x.x) ဖြစ်နေရင်၊
    //         // Flutter App ပေါ်မှာ {SERVER_IP} လို့ မှန်မှန်ကန်ကန် ပြန်ပေါ်အောင် စာသား ပြောင်းပေးလိုက်မယ်။

    //         if ($host['address'] === $server->ip_address) {
    //             $host['address'] = '{SERVER_IP}';
    //         }
    //         if (isset($host['sni']) && $host['sni'] === $server->ip_address) {
    //             $host['sni'] = '{SERVER_IP}';
    //         }
    //         if (isset($host['host']) && $host['host'] === $server->ip_address) {
    //             $host['host'] = '{SERVER_IP}';
    //         }

    //         return response()->json($host);
    //     }

    //     // Marzban မှာ ဘာ Host မှ မရှိသေးရင် Default အနေနဲ့ အလွတ် ပြန်ပို့ပေးမယ်
    //     return response()->json([
    //         'remark'  => 'Auto Host',
    //         'address' => '{SERVER_IP}',
    //         'sni'     => '{SERVER_IP}',
    //         'host'    => '{SERVER_IP}',
    //     ]);
    // }

    // 9. Fetch Users From Panel
    public function fetchUsersFromPanel($server)
    {
        $baseUrl = $this->getBaseUrl($server);
        $token   = $this->getToken($server);
        if (! $token) {
            return [];
        }

        try {
            $response = Http::timeout(15)->withoutVerifying()->withToken($token)->get("{$baseUrl}/api/users");
            return $response->successful() ? $response->json()['users'] : [];
        } catch (\Exception $e) {
            Log::error("Fetch Users Error for {$server->name}: " . $e->getMessage());
            return [];
        }
    }

    // 10. Reset User Traffic (GB Reset)
    public function resetUserDataUsage($server, $username)
    {
        // API ခေါ်တာမို့ IP အတိအကျ သုံးတာ အကောင်းဆုံးပါ
        $protocol   = $server->port == 443 ? 'https' : 'http';
        $apiBaseUrl = "{$protocol}://{$server->ip_address}:{$server->port}";

        $token = $this->getToken($server);
        if (! $token) {
            return false;
        }

        $response = Http::withoutVerifying()
            ->withToken($token)
            ->post("{$apiBaseUrl}/api/user/{$username}/reset");

        return $response->successful();
    }

    // 11. System Stats (Dashboard)
    public function getSystemStats($server)
    {
        $protocol   = $server->port == 443 ? 'https' : 'http';
        $apiBaseUrl = "{$protocol}://{$server->ip_address}:{$server->port}";

        $token = $this->getToken($server);
        if (! $token) {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->withoutVerifying()
                ->withToken($token)
                ->get("{$apiBaseUrl}/api/system");

            return $response->successful() ? $response->json() : null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
// namespace App\Services;

// use App\Models\Server;
// use Illuminate\Support\Facades\Http;
// use Illuminate\Support\Facades\Log;

// class MarzbanService
// {
//     // --- Helper Function: Base URL တည်ဆောက်ရန် ---
//     private function getBaseUrl(Server $server)
//     {
//         $protocol = $server->port == 443 ? 'https' : 'http';
//         return "{$protocol}://{$server->ip_address}:{$server->port}";
//     }

//     // --- Helper Function: Token ယူရန် ---
//     private function getToken(Server $server)
//     {
//         $baseUrl = $this->getBaseUrl($server);

//         try {
//             $response = Http::timeout(10)->withoutVerifying()->asForm()->post("{$baseUrl}/api/admin/token", [
//                 'username' => $server->username,
//                 'password' => $server->password,
//             ]);

//             if ($response->successful()) {
//                 return $response->json()['access_token'];
//             }

//             Log::error("Marzban Login Failed for {$server->name}: " . $response->body());
//             return null;
//         } catch (\Exception $e) {
//             Log::error("Marzban Connection Error for {$server->name}: " . $e->getMessage());
//             return null;
//         }
//     }

//     // 1. Create User
//     public function createUser(Server $server, $username, $expireDate, $dataLimitGB, $selectedProtocols, $note = null, $onHold = false)
//     {
//         $baseUrl = $this->getBaseUrl($server);

//         // ၂။ Token ယူခြင်း
//         $token = $this->getToken($server);
//         if (! $token) {
//             return ['status' => false, 'message' => "Login Failed on {$server->name}"];
//         }

//         // ၃။ Protocol & Inbound များ ရွေးချယ်ခြင်း
//         $proxies  = [];
//         $inbounds = [];

//         // VLESS (Reality)
//         if (! empty($selectedProtocols['vless'])) {
//             $proxies['vless']  = ['flow' => 'xtls-rprx-vision'];
//             $inbounds['vless'] = ['VLESS_REALITY']; // Config Tag နဲ့ တူရမည်
//         }

//         // VMESS (TCP)
//         if (! empty($selectedProtocols['vmess'])) {
//             $proxies['vmess']  = (object) []; // Empty Object ပို့ရမည်
//             $inbounds['vmess'] = ['VMESS_TCP'];
//         }

//         // TROJAN (TCP)
//         if (! empty($selectedProtocols['trojan'])) {
//             $proxies['trojan']  = (object) []; // Empty Object ပို့ရမည်
//             $inbounds['trojan'] = ['TROJAN_TCP'];
//         }

//         // ၄။ Data Limit & Date တွက်ချက်ခြင်း
//         $limitBytes = $dataLimitGB ? ($dataLimitGB * 1024 * 1024 * 1024) : 0;
//         $expireTimestamp = $expireDate ? strtotime($expireDate) : 0;

//         // ၅။ Marzban သို့ Request ပို့ခြင်း
//         $response = Http::withoutVerifying()->withToken($token)->post("{$baseUrl}/api/user", [
//             'username'   => $username,
//             'proxies'    => $proxies,
//             'inbounds'   => $inbounds,
//             'expire'     => $expireTimestamp,
//             'data_limit' => $limitBytes,
//             'status'     => $onHold ? 'disabled' : 'active',
//             'note'       => $note,
//             'sub_title'  => 'AK TECH VPN',
//         ]);

//         // ၆။ အဖြေပြန်စစ်ခြင်း
//         if ($response->successful()) {
//             $data = $response->json();

//             $marzbanRawUrl = $data['subscription_url'] ?? "";

//             if (! empty($marzbanRawUrl) && ! str_starts_with($marzbanRawUrl, 'http')) {
//                 $host          = $server->domain ? $server->domain : $server->ip_address;
//                 $protocol      = ($server->port == 443) ? 'https' : 'http';
//                 $marzbanRawUrl = "{$protocol}://{$host}/" . ltrim($marzbanRawUrl, '/');
//             }
//             return [
//                 'status'           => true,
//                 'username'         => $username,
//                 'subscription_url' => $marzbanRawUrl,
//                 'data'             => $data,
//             ];
//         }

//         return ['status' => false, 'message' => $response->body()];
//     }

//     // 2. Delete User
//     public function deleteUser(Server $server, $username)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);

//         if ($token) {
//             Http::withoutVerifying()->withToken($token)->delete("{$baseUrl}/api/user/{$username}");
//         }
//     }

//     // 3. Update User (Renew / Edit Note)
//     public function updateUser(Server $server, $username, $expireDate, $dataLimitGB, $selectedProtocols, $note, $status)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);
//         if (! $token) {
//             return false;
//         }

//         $proxies  = [];
//         $inbounds = [];

//         if (! empty($selectedProtocols['vless'])) {
//             $proxies['vless']  = ['flow' => 'xtls-rprx-vision'];
//             $inbounds['vless'] = ['VLESS_REALITY'];
//         }
//         if (! empty($selectedProtocols['vmess'])) {
//             $proxies['vmess']  = (object) [];
//             $inbounds['vmess'] = ['VMESS_TCP'];
//         }
//         if (! empty($selectedProtocols['trojan'])) {
//             $proxies['trojan']  = (object) [];
//             $inbounds['trojan'] = ['TROJAN_TCP'];
//         }

//         $limitBytes = $dataLimitGB ? ($dataLimitGB * 1024 * 1024 * 1024) : 0;
//         $expireTimestamp = $expireDate ? strtotime($expireDate) : 0;

//         $response = Http::withoutVerifying()->withToken($token)->put("{$baseUrl}/api/user/{$username}", [
//             'proxies'    => $proxies,
//             'inbounds'   => $inbounds,
//             'expire'     => $expireTimestamp,
//             'data_limit' => $limitBytes,
//             'note'       => $note,
//             'status'     => $status,
//             'sub_title'  => 'AK TECH VPN',
//         ]);

//         return $response->successful();
//     }

//     // 4. Get All Users
//     public function getAllUsers(Server $server)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);
//         if (! $token) {
//             return [];
//         }

//         try {
//             $response = Http::timeout(5)->withoutVerifying()->withToken($token)->get("{$baseUrl}/api/users");

//             if ($response->successful()) {
//                 return $response->json()['users'];
//             }
//         } catch (\Exception $e) {
//             return [];
//         }

//         return [];
//     }

//     // 5. Get Core Config
//     public function getCoreConfig(Server $server)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);
//         if (! $token) {
//             return null;
//         }

//         $response = Http::withoutVerifying()->withToken($token)->get("{$baseUrl}/api/core/config");
//         return $response->json();
//     }

//     // 6. Update Core Config
//     public function updateCoreConfig(Server $server, $newConfig)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);
//         if (! $token) {
//             return false;
//         }

//         $response = Http::withoutVerifying()->withToken($token)->put("{$baseUrl}/api/core/config", $newConfig);
//         return $response->successful();
//     }

//     // 7. Add Host (Domain Masking)
//     public function addHost($server, $data)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);
//         if (! $token) {
//             return ['status' => false, 'message' => 'Auth Failed'];
//         }

//         $inboundTags = ['VLESS_REALITY', 'VMESS_TCP', 'TROJAN_TCP'];

//         try {
//             $existingHosts = Http::withToken($token)->get("{$baseUrl}/api/hosts");
//             $hostsMap = $existingHosts->successful() ? $existingHosts->json() : [];

//             $newHostData = [
//                 "remark"           => $data['remark'],
//                 "address"          => $data['address'],
//                 "sni"              => $data['sni'],
//                 "host"             => $data['host'],
//                 "security"         => "inbound_default",
//                 "alpn"             => "",
//                 "fingerprint"      => "",
//                 "allow_insecure"   => false,
//                 "is_disabled"      => false,
//                 "mux_enable"       => false,
//                 "fragment_setting" => null,
//                 "noise_setting"    => null,
//                 "inbound_tags"     => $inboundTags,
//             ];

//             $hostsMap[$data['address']] = $newHostData;

//             $response = Http::withToken($token)->put("{$baseUrl}/api/hosts", $hostsMap);

//             return [
//                 'status'  => $response->successful(),
//                 'data'    => $response->json(),
//                 'message' => $response->body(),
//             ];

//         } catch (\Exception $e) {
//             return ['status' => false, 'message' => $e->getMessage()];
//         }
//     }

//     // 8. Get Host
//     public function getHost($server)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);
//         if (! $token) {
//             return null;
//         }

//         try {
//             $response = Http::timeout(5)->withToken($token)->get("{$baseUrl}/api/hosts");

//             if ($response->successful()) {
//                 $data = $response->json();
//                 foreach ($data as $tag => $hostsList) {
//                     if (is_array($hostsList) && count($hostsList) > 0) {
//                         return $hostsList[0];
//                     }
//                 }
//             }
//             return null;

//         } catch (\Exception $e) {
//             Log::error("GetHost Error: " . $e->getMessage());
//             return null;
//         }
//     }

//     // 9. Fetch Users From Panel
//     public function fetchUsersFromPanel($server)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);
//         if (! $token) {
//             return [];
//         }

//         try {
//             $response = Http::timeout(15)->withToken($token)->get("{$baseUrl}/api/users");

//             return $response->successful() ? $response->json()['users'] : [];
//         } catch (\Exception $e) {
//             Log::error("Fetch Users Error for {$server->name}: " . $e->getMessage());
//             return [];
//         }
//     }

//     // 10. Reset User Traffic (GB Reset)
//     public function resetUserDataUsage($server, $username)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);
//         if (! $token) return false;

//         $response = \Illuminate\Support\Facades\Http::withoutVerifying()
//             ->withToken($token)
//             ->post("{$baseUrl}/api/user/{$username}/reset");

//         return $response->successful();
//     }

//     public function getSystemStats($server)
//     {
//         $baseUrl = $this->getBaseUrl($server);
//         $token = $this->getToken($server);
//         if (! $token) return null;

//         try {
//             $response = \Illuminate\Support\Facades\Http::timeout(10)
//                         ->withoutVerifying()
//                         ->withToken($token)
//                         ->get("{$baseUrl}/api/system");

//             return $response->successful() ? $response->json() : null;
//         } catch (\Exception $e) {
//             return null;
//         }
//     }
// }
