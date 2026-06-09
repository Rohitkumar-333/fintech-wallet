<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key', 255);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('route', 255);
            $table->string('request_hash', 64);
            $table->json('response_payload')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->enum('status', ['processing', 'completed', 'failed'])->default('processing');
            $table->timestamp('locked_at')->nullable();
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->unique(['user_id', 'key', 'route'], 'idempotency_keys_user_key_route_unique');
            $table->index('status', 'idempotency_keys_status_index');
            $table->index('expires_at', 'idempotency_keys_expires_at_index');
            $table->index('request_hash', 'idempotency_keys_request_hash_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
