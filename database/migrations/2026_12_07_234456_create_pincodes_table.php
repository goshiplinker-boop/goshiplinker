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
        Schema::create('pincodes', function (Blueprint $table) {
            $table->id();

            $table->char('pincode', 6);
            $table->string('city', 100);
            $table->string('district', 100);
            $table->char('state_code', 2);

            $table->boolean('status')->default(1);
            $table->timestamps();

            // Optimized composite indexes
            $table->index(['pincode', 'city', 'state_code', 'status']);
            $table->index(['state_code', 'city', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pincode_master');
    }
};
