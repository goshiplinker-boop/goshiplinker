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
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_id')->nullable();
            $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('cascade');
            $table->string('template_name');
            $table->string('template_code')->nullable();

            $table->enum('category', [
                'marketing',
                'utility',
                'authentication'
            ])->default('utility');

            $table->string('language_code', 10)->default('en');

            $table->enum('header_type', [
                'none',
                'text',
                'image',
                'video',
                'file',
                "location"
            ])->default('none');

            $table->string('header_text')->nullable();

            $table->text('body');

            $table->string('footer_text')->nullable();

            $table->json('buttons')->nullable();

            $table->json('variables')->nullable();

            $table->string('provider')->nullable();

            $table->enum('provider_status', [
                'pending',
                'approved',
                'rejected',
                'inactive'
            ])->default('pending');
            $table->boolean('status')->default(0);
            $table->timestamps();

            $table->index('template_name');
            $table->index('provider_status');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_templates');
    }
};
