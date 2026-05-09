<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    // ၁။ Server များ သိမ်းမည့် Table
    Schema::create('servers', function (Blueprint $table) {
        $table->id();
        $table->string('name');             // SG-1, US-1
        $table->string('ip_address');       // 157.245.xx.xx
        $table->integer('port')->default(443); // HTTPS port
        $table->string('username');         // admin
        $table->string('password');         // admin123 (Encrypted)
        $table->string('domain')->nullable(); // vm.gigfottv.com
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    // ၂။ User များ သိမ်းမည့် Table
    Schema::create('vpn_users', function (Blueprint $table) {
        $table->id();
        $table->foreignId('server_id')->constrained('servers')->onDelete('cascade');
        $table->string('username');         // user_xxx
        $table->timestamp('expired_at');    // ကုန်ဆုံးရက်
        $table->text('subscription_url');   // Link ရှည်ကြီး
        $table->string('note')->nullable(); // မှတ်ချက်
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marzban_tables');
    }
};
