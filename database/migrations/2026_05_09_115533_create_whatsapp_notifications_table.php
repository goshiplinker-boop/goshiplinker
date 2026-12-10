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
        Schema::create('whatsapp_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');

            $table->unsignedBigInteger('order_id')->nullable();

            $table->unsignedBigInteger('shipment_id')->nullable();

            $table->foreignId('template_id')
                ->nullable()
                ->constrained('whatsapp_templates')
                ->nullOnDelete();

            $table->string('mobile', 20);

            $table->string('customer_name')->nullable();

            $table->longText('message')->nullable();

            $table->json('payload')->nullable();

            $table->string('provider')->nullable();

            $table->string('provider_message_id')->nullable();
            $table->decimal('price', 10, 4)->default(0);
            $table->enum('status', [
                'pending',
                'queued',
                'processing',
                'sent',
                'delivered',
                'read',
                'failed'
            ])->default('pending');

            $table->text('failure_reason')->nullable();

            $table->unsignedTinyInteger('retry_count')->default(0);

            $table->enum('priority', [
                'low',
                'normal',
                'high'
            ])->default('normal');

            $table->timestamp('schedule_at')->nullable();

            $table->timestamp('sent_at')->nullable();

            $table->timestamp('delivered_at')->nullable();

            $table->timestamp('read_at')->nullable();
        
            $table->timestamps();

            $table->index('mobile');
            $table->index('status');
            $table->index('order_id');
            $table->index('shipment_id');
            $table->index('provider_message_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_notifications');
    }
};
