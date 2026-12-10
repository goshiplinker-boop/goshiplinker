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
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('cod_confirm')->nullable()->after('order_tags')->comment('0: Not Confirmed, 1: Confirmed,2: Cancelled,3: Failed');
            $table->index('cod_confirm', 'idx_orders_cod_confirm');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_cod_confirm');
            $table->dropColumn('cod_confirm');
        });
    }
};
