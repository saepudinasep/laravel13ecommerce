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
        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_per_user')->nullable();
        });
        Schema::table('orders', fn(Blueprint $table) => $table->index('coupon_code'));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', fn(Blueprint $table) => $table->dropIndex(['coupon_code']));
        Schema::table('coupons', fn(Blueprint $table) => $table->dropColumn(['usage_limit', 'usage_per_user']));
    }
};
