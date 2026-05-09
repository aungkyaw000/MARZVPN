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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('reseller'); // admin or reseller
            $table->timestamp('expired_at')->nullable(); // Reseller သက်တမ်း
            $table->boolean('is_active')->default(true); // Ban ချင်ရင် ပိတ်ဖို့
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
};
