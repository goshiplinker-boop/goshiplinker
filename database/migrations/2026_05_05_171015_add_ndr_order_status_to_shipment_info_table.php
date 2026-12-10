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
        Schema::table('shipment_info', function (Blueprint $table) {
            $table->boolean('ndr_order_status')->default(0)->after('label_generated')->comment('0: Not NDR, 1: NDR');
            $table->index('ndr_order_status', 'idx_si_ndr_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipment_info', function (Blueprint $table) {
            $table->dropIndex('idx_si_ndr_status');
            $table->dropColumn('ndr_order_status');
        });
    }
};
