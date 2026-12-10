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
        Schema::create('customer_rto_stats', function (Blueprint $table) {
            $table->id();

            $table->string('phone_number', 30);

            $table->unsignedInteger('total_shipments')->default(0);

            $table->unsignedInteger('delivered_shipments')->default(0);

            $table->unsignedInteger('rto_shipments')->default(0);

            $table->unsignedInteger('ndr_shipments')->default(0);

            $table->decimal('delivery_rate', 5, 2)->default(0);

            $table->decimal('rto_rate', 5, 2)->default(0);

            $table->decimal('ndr_rate', 5, 2)->default(0);

            $table->timestamps();

            $table->unique('phone_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_rto_stats');
    }
};
