<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
           
            $table->decimal(
                'wallet_balance',
                10,
                2
            )->default(0)
             ->after('status');
            $table->json('vas')->nullable()->after('utm_data');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('wallet_balance');
            $table->dropColumn('vas');
        });
    }
};