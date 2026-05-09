<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
class VpnUser extends Model
{
    use HasFactory;

   protected $fillable = [
        'server_id',
        'username',
        'name',
        'status', // <--- ဒီကောင် မရှိမဖြစ် ပါရပါမယ်
        'expired_at',
        'data_limit',
        'used_traffic',
        'note',
        'subscription_url',
        'proxies',
    ];

    // Data တွေကို JSON အနေနဲ့ သိမ်းချင်ရင် (Protocols အတွက်)
    protected $casts = [
        'proxies' => 'array',
        'expired_at' => 'datetime',
            'used_traffic' => 'integer',

    ];

   
    
    public function server()
    {
        return $this->belongsTo(Server::class);
    }


    // protected function subscriptionUrl(): Attribute
    // {
    //     return Attribute::make(
    //         get: function ($value) {
    //             // အကယ်၍ value က http နဲ့ မစဘူးဆိုရင် (ဥပမာ /sub/... ဖြစ်နေရင်)
    //             if ($value && !str_starts_with($value, 'http')) {
                    
    //                 // ရှေ့မှာ / ပါနေရင် ဖယ်ထုတ်မယ်
    //                 $path = ltrim($value, '/');
                    
    //                 // ဆာဗာရဲ့ Domain ဒါမှမဟုတ် IP ကို ယူမယ်
    //                 $domain = $this->server->domain ?? $this->server->ip_address;
                    
    //                 // Domain မှာ http:// ပါမပါ စစ်မယ်
    //                 $prefix = str_starts_with($domain, 'http') ? '' : 'https://';
                    
    //                 // အပြည့်အစုံ ပေါင်းပေးလိုက်မယ်
    //                 return "{$prefix}{$domain}/{$path}";
    //             }
                
    //             return $value;
    //         },
    //     );
    // }

    // app/Models/VpnUser.php
protected function subscriptionUrl(): Attribute
{
    return Attribute::make(
        get: function ($value) {
            // Laravel Server ရဲ့ အခြေခံ URL ကို ယူမယ် (ဥပမာ: https://your-laravel-admin.com)
            // ဒါက config/app.php ထဲက APP_URL ကို ယူတာပါ
            $appUrl = config('app.url'); 
            
            // အကယ်၍ APP_URL က http://localhost ဖြစ်နေရင် လက်ရှိ Laravel server ရဲ့ host ကို ယူမယ်
            if ($appUrl == 'http://localhost') {
                $appUrl = request()->getSchemeAndHttpHost();
            }

            // Marzban domain အစား Laravel ရဲ့ Domain/IP နဲ့ /vip/username လို့ ထွက်လာစေမယ်
            return rtrim($appUrl, '/') . "/vip/{$this->username}";
        },
    );
}
}