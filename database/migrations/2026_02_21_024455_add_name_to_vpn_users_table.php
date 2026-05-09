<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
    {
        Schema::table('vpn_users', function (Blueprint $table) {
            // username နောက်မှာ name ဆိုတဲ့ column အသစ်ထည့်မည်
            $table->string('name')->nullable()->after('username'); 
        });
    }

    public function down(): void
    {
        Schema::table('vpn_users', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
};
