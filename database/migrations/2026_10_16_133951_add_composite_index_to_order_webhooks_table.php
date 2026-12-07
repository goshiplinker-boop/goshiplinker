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
        Schema::table('order_webhooks', function (Blueprint $table) {
            $table->index(
                ['channel_id','channel_order_id', 'webhook_type'],
                'order_webhooks_channel_order_type_channel_idx'
            );

            $table->index('created_at', 'order_webhooks_created_at_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_webhooks', function (Blueprint $table) {
            $table->dropIndex('order_webhooks_channel_order_type_channel_idx');
            $table->dropIndex('order_webhooks_created_at_idx');
        });
    }
};
