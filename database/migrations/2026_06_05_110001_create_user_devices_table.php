<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_id', 64);
            $table->string('device_name', 255)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('token_jti', 64)->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'device_id'], 'user_devices_user_device_unique');
            $table->index(['user_id', 'is_active'], 'user_devices_user_active_index');
            $table->index('token_jti', 'user_devices_token_jti_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_devices');
    }
};
