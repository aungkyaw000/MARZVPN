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
            // status ကော်လံ မရှိသေးရင် ထည့်မယ် (username နောက်မှာထားမယ်)
            if (!Schema::hasColumn('vpn_users', 'status')) {
                $table->string('status')->default('active')->after('username');
            }
        });
    }

    public function down()
    {
        Schema::table('vpn_users', function (Blueprint $table) {
            if (Schema::hasColumn('vpn_users', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
