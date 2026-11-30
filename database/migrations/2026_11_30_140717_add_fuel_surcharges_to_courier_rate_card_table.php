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
        Schema::table('courier_rate_card', function (Blueprint $table) {
            $table->decimal('fuel_surcharge', 10, 2)->after('additional_freight');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courier_rate_card', function (Blueprint $table) {
            $table->dropColumn('fuel_surcharge');
        });
    }
};
