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
        Schema::create('courier_rto_stats', function (Blueprint $table) {
             $table->id();

            $table->unsignedBigInteger('courier_id');

            $table->string('pincode', 20);

            $table->unsignedInteger('total_shipments')->default(0);

            $table->unsignedInteger('delivered_shipments')->default(0);

            $table->unsignedInteger('rto_shipments')->default(0);

            $table->decimal('delivery_rate', 5, 2)->default(0);

            $table->decimal('rto_rate', 5, 2)->default(0);

            $table->timestamps();

            $table->unique(
                [
                    'courier_id',
                    'pincode'
                ],
                'courier_rto_stats_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courier_rto_stats');
    }
};
