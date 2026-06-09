<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method', 10);
            $table->string('path', 500);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('idempotency_key', 255)->nullable();
            $table->json('request_headers')->nullable();
            $table->json('request_body')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->json('response_body')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at', 'api_logs_created_at_index');
            $table->index(['user_id', 'created_at'], 'api_logs_user_created_index');
            $table->index(['method', 'path', 'created_at'], 'api_logs_endpoint_created_index');
            $table->index('response_status', 'api_logs_response_status_index');
            $table->index('idempotency_key', 'api_logs_idempotency_key_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_logs');
    }
};
