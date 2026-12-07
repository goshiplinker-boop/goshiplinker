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
        Schema::create('ndr_orders_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');

            // Relations
            $table->unsignedBigInteger('order_id');

            // Contact & address snapshot
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('landmark')->nullable();
            // NDR core fields
            $table->string('ndr_status')->nullable(); // open / reattempt / delivered / cancelled
            $table->string('ndr_reason')->nullable();
            $table->text('remarks')->nullable();

            // Added requested fields
            $table->date('preferred_delivery_date')->nullable();
            $table->longText('ndr_api_response')->nullable();
            

            // Action info
            $table->unsignedBigInteger('action')->nullable();
            $table->enum('status', ['REATTEMPT_REQUESTED', 'RTO_REQUESTED'])->default('REATTEMPT_REQUESTED');
            $table->timestamps();

            // Indexes
            $table->index('order_id');
            $table->index('company_id');
            $table->index('ndr_status');
            $table->index('status');

            // Foreign keys
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ndr_orders_history');
    }
};
