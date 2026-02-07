<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->string('license_key')->unique(); // The key you give the user
            $table->string('client_name');           // Name of the shop/owner
            $table->string('hardware_id')->nullable(); // Will be filled on first activation
            $table->timestamp('expires_at');         // When the license ends
            $table->timestamp('last_check')->nullable(); // Last verification check
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('license');
    }
};
