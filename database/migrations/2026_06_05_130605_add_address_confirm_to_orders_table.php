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
            $table->boolean('address_confirm')->nullable()->comment('0: Not Confirmed, 1: Confirmed,2: Address Updated,3: Failed')->after('cod_confirm');
            $table->index('address_confirm', 'idx_orders_address_confirm');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_address_confirm');
            $table->dropColumn('address_confirm');
        });
    }
};
