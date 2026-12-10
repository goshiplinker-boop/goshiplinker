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
            $table->string('s_zipcode', 20)->nullable()->change();
            // Change billing zipcode to string
            $table->string('b_zipcode', 20)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->integer('s_zipcode')->nullable()->change();
            $table->integer('b_zipcode')->nullable()->change();
        });
    }
};
