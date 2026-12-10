<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('billing_mode', 20)->default('prepaid')->after('subscription_plan');
            $table->timestamp('billing_bypass_until')->nullable()->after('billing_mode');
            $table->string('billing_bypass_reason')->nullable()->after('billing_bypass_until');
            $table->unsignedBigInteger('postpaid_plan_id')->nullable()->after('billing_bypass_reason');

            $table->index('billing_mode');
            $table->index('billing_bypass_until');
        });

        DB::table('companies')->update(['billing_mode' => 'postpaid']);
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['billing_mode']);
            $table->dropIndex(['billing_bypass_until']);
            $table->dropColumn([
                'billing_mode',
                'billing_bypass_until',
                'billing_bypass_reason',
                'postpaid_plan_id',
            ]);
        });
    }
};
