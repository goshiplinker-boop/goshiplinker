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
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
              
            $table->unsignedBigInteger('company_id');

            $table->enum(
                'type',
                ['credit', 'debit']
            );

            $table->string('module')
                ->nullable();

            $table->decimal(
                'amount',
                10,
                2
            );

            $table->decimal(
                'opening_balance',
                10,
                2
            );

            $table->decimal(
                'closing_balance',
                10,
                2
            );

            $table->unsignedBigInteger('reference_id')
                ->nullable();

            $table->text('remark')
                ->nullable();

            $table->timestamps();

            $table->index('company_id');

            $table->index('reference_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
