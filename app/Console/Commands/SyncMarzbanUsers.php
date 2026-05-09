<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Server;
use App\Models\VpnUser;
use App\Services\MarzbanService;
use Illuminate\Support\Facades\Log;

class SyncMarzbanUsers extends Command
{
    // Command ခေါ်မည့် နာမည်
    protected $signature = 'vpn:sync-users';

    // Command အကြောင်း ရှင်းလင်းချက်
    protected $description = 'Auto sync VPN users data and traffic from Marzban servers';

    public function handle(MarzbanService $marzban)
    {
        $this->info('Starting Marzban users sync...');
        $servers = Server::where('is_active', true)->get();
        $totalSynced = 0;

        foreach ($servers as $server) {
            try {
                $marzbanUsers = $marzban->fetchUsersFromPanel($server);

                if (!empty($marzbanUsers)) {
                    foreach ($marzbanUsers as $u) {
                        
                        // Link Logic
                        $protocol = $server->port == 443 ? 'https' : 'http';
                        $domainOrIp = $server->domain ?? $server->ip_address;
                        $subLink = $u['subscription_url'] ?? "";
                        if (empty($subLink)) {
                            $path = $server->sub_path ?? 'sub';
                            $subLink = "{$protocol}://{$domainOrIp}/{$path}/{$u['token']}";
                        } else if ($server->domain) {
                            $subLink = str_replace(['localhost', '127.0.0.1', $server->ip_address], $server->domain, $subLink);
                        }

                        // Date Logic
                        $expireDate = null;
                        if (!empty($u['expire']) && $u['expire'] > 0) {
                            $expireDate = date('Y-m-d H:i:s', $u['expire']);
                        }

                        $limit = isset($u['data_limit']) ? (int) $u['data_limit'] : 0;
                        $used = isset($u['used_traffic']) ? (int) $u['used_traffic'] : 0;
                        $proxiesData = isset($u['proxies']) ? json_encode($u['proxies']) : null;

                        VpnUser::updateOrCreate(
                            ['username' => $u['username'], 'server_id' => $server->id],
                            [
                                'status' => $u['status'],
                                'expired_at' => $expireDate,
                                'data_limit' => $limit,
                                'used_traffic' => $used,
                                'note' => $u['note'] ?? null,
                                'subscription_url' => $subLink,
                                'proxies' => $proxiesData,
                                'updated_at' => now(),
                            ]
                        );
                        $totalSynced++;
                    }
                }
            } catch (\Exception $e) {
                Log::error("Cron Sync Error for Server ID {$server->id}: " . $e->getMessage());
            }
        }

        $this->info("Successfully synced {$totalSynced} users.");
    }
}