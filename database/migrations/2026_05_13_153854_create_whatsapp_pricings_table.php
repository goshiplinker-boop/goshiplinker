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
        Schema::create('whatsapp_pricings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');

            $table->decimal('marketing_price', 10, 4)
                ->default(0);

            $table->decimal('utility_price', 10, 4)
                ->default(0);

            $table->decimal('authentication_price', 10, 4)
                ->default(0);
            $table->decimal('utility_confirmation_price', 10, 4)
                ->default(0);

            $table->timestamps();

            $table->index('company_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_pricings');
    }
};
