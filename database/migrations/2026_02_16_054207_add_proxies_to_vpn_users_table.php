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
        Schema::table('vpn_users', function (Blueprint $table) {
            // proxies ကော်လံ မရှိသေးရင် ထည့်မယ်
            if (!Schema::hasColumn('vpn_users', 'proxies')) {
                // JSON data သိမ်းဖို့အတွက် json type သုံးမယ် (သို့မဟုတ် text)
                $table->json('proxies')->nullable()->after('status');
            }
        });
    }

    public function down()
    {
        Schema::table('vpn_users', function (Blueprint $table) {
            if (Schema::hasColumn('vpn_users', 'proxies')) {
                $table->dropColumn('proxies');
            }
        });
    }
};
