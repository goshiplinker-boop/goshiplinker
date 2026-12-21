
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('code')->unique();

            // Encrypted credentials are stored in this column.
            $table->longText('credentials')->nullable();

            $table->enum('environment', [
                'sandbox',
                'production'
            ])->default('sandbox');

            $table->boolean('is_active')->default(false);
            $table->boolean('is_default')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
