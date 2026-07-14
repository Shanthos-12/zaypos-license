<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->string('fingerprint')->nullable()->after('hardware_id');
            $table->string('status')->default('pending')->after('is_active');
            $table->timestamp('activated_at')->nullable()->after('status');
            $table->unsignedInteger('seats_used')->default(0)->after('activated_at');
            $table->unsignedInteger('max_seats')->default(1)->after('seats_used');
            $table->text('customer_notes')->nullable()->after('max_seats');

            $table->index('status');
            $table->index('fingerprint');
        });
    }

    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['fingerprint']);
            $table->dropColumn([
                'fingerprint',
                'status',
                'activated_at',
                'seats_used',
                'max_seats',
                'customer_notes',
            ]);
        });
    }
};
