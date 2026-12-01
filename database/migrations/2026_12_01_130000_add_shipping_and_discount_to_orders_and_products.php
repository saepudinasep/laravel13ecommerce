<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('weight')->default(1000);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('coupon_code')->nullable();
            $table->decimal('discount', 14, 2)->default(0);
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->string('shipping_service')->nullable();
            $table->string('shipping_destination')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['coupon_code', 'discount', 'shipping_cost', 'shipping_service', 'shipping_destination']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('weight');
        });
    }
};
