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
        Schema::create('rto_recommendations', function (Blueprint $table) {
             $table->id();

            $table->unsignedBigInteger('company_id');

            $table->unsignedBigInteger('order_id');

            $table->unsignedTinyInteger('risk_score');
            $table->unsignedTinyInteger('address_score')->nullable();
            $table->string('address_quality')->nullable();
            $table->decimal('delivery_probability', 5, 2)->nullable();
            $table->string('grade', 2)->nullable();
            $table->enum('risk_level', [
                'LOW',
                'MEDIUM',
                'HIGH',
                'CRITICAL'
            ]);

            $table->text('recommended_action')->nullable();

            $table->unsignedBigInteger('recommended_courier_id')->nullable();

            $table->json('factors')->nullable();
            
            $table->timestamp('generated_at');

            $table->timestamps();

            $table->unique(
                ['order_id'],
                'rto_recommendations_order_unique'
            );

            $table->index(
                ['company_id', 'risk_score'],
                'rto_recommendations_score_idx'
            );

            $table->index(
                ['company_id', 'risk_level'],
                'rto_recommendations_level_idx'
            );

            $table->index(
                ['company_id', 'generated_at'],
                'rto_recommendations_generated_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rto_recommendations');
    }
};
