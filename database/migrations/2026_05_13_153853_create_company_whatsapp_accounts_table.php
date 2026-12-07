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
        Schema::create('company_whatsapp_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->string('business_profile_id')
                ->nullable();

            $table->string('display_name')
                ->nullable();

            $table->string('business_name')
                ->nullable();

            $table->string('email')
                ->nullable();
            $table->string('password')
                ->nullable();
            $table->text('token')
                ->nullable();
            $table->string('phone_number')
                ->nullable();

            $table->string('timezone')
                ->nullable();

            $table->string('currency')
                ->default('INR');

            $table->string('company_size')
                ->nullable();

            $table->string('status')
                ->nullable();

            $table->timestamps();

            $table->index('company_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_whatsapp_accounts');
    }
};
