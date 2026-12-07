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
        Schema::table('tracking_history', function (Blueprint $table) {
            $table->index(
                ['order_id', 'current_shipment_status_date'],
                'idx_order_date'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tracking_history', function (Blueprint $table) {
            $table->dropIndex('idx_order_date');
        });
    }
};
