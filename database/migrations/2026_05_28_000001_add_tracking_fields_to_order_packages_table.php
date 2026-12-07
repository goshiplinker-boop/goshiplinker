<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_packages', function (Blueprint $table) {
            $table->string('parent_tracking_id')->nullable()->after('package_code');
            $table->string('tracking_number')->nullable()->after('parent_tracking_id');
            $table->string('tracking_status')->nullable()->after('tracking_number');
            $table->string('tracking_status_code')->nullable()->after('tracking_status');
            $table->dateTime('tracking_status_date')->nullable()->after('tracking_status_code');
            $table->string('tracking_location')->nullable()->after('tracking_status_date');

            $table->index(['tracking_number']);
            $table->index(['parent_tracking_id']);
        });
    }

    public function down(): void
    {
        Schema::table('order_packages', function (Blueprint $table) {
            $table->dropIndex(['tracking_number']);
            $table->dropIndex(['parent_tracking_id']);
            $table->dropColumn([
                'parent_tracking_id',
                'tracking_number',
                'tracking_status',
                'tracking_status_code',
                'tracking_status_date',
                'tracking_location',
            ]);
        });
    }
};
