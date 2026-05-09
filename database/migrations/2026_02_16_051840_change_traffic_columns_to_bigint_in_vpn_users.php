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
            
            // used_traffic ကော်လံ မရှိသေးရင် အသစ်ထည့်မယ် (BIGINT နဲ့)
            if (!Schema::hasColumn('vpn_users', 'used_traffic')) {
                $table->bigInteger('used_traffic')->default(0);
            } else {
                // ရှိပြီးသားဆိုရင် Type ပြောင်းမယ်
                $table->bigInteger('used_traffic')->default(0)->change();
            }

            // data_limit ကော်လံ မရှိသေးရင် အသစ်ထည့်မယ်
            if (!Schema::hasColumn('vpn_users', 'data_limit')) {
                $table->bigInteger('data_limit')->nullable();
            } else {
                // ရှိပြီးသားဆိုရင် Type ပြောင်းမယ်
                $table->bigInteger('data_limit')->nullable()->change();
            }
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vpn_users', function (Blueprint $table) {
            //
        });
    }
};
