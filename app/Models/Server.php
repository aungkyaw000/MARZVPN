<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Server extends Model
{
    protected $fillable = ['name', 'ip_address', 'port', 'username', 'password', 'domain', 'is_active'];

    protected $casts = [
        'password' => 'encrypted', // Password ကို လုံခြုံရေးအရ Encrypt လုပ်သိမ်းမည်
    ];

    public function vpn_users() {
    return $this->hasMany(VpnUser::class);
}
}
