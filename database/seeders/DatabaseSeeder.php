<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    // public function run(): void
    // {
    //     // User::factory(10)->create();

    //     User::factory()->create([
    //         'name' => 'Test User',
    //         'email' => 'test@example.com',
    //     ]);
    // }

//     public function run()
// {
//     \App\Models\Server::create([
//         'name' => 'SG-Server-1',
//         'ip_address' => '157.245.156.39', // အစ်ကို့ IP
//         'port' => 443,                    // HTTPS သုံးထားရင် 443
//         'username' => 'admin',            // Marzban Username
//         'password' => 'admin123',         // Marzban Password
//         'domain' => 'vm.gigfottv.com',    // အစ်ကို့ Domain
//         'is_active' => true
//     ]);
// }

public function run(): void
{
    \App\Models\User::create([
        'name' => 'Super Admin',
        'email' => 'kohtet@gmail.com',
        'password' => bcrypt('myeikmyanmar'),
        'role' => 'admin',
    ]);
}
}
