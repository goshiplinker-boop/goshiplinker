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
        Schema::table('pickup_locations', function (Blueprint $table) {
            $table->boolean('is_to_pay')->default(false)->after('default');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pickup_locations', function (Blueprint $table) {
            $table->dropColumn('is_to_pay');
        });
    }
};
