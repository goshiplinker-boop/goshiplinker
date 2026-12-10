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
        Schema::table('buyer_invoice_settings', function (Blueprint $table) {
            $table->json('extra_details')->nullable()->after('invoice_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('buyer_invoice_settings', function (Blueprint $table) {
            $table->dropColumn('extra_details');
        });
    }
};
