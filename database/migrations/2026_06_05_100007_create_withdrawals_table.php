<?php

use Database\Support\MigrationChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->decimal('amount', 19, 4);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->timestamp('processing_started_at')->nullable();
            $table->string('idempotency_key', 255)->nullable();
            $table->uuid('transaction_uuid')->nullable();
            $table->json('payout_details')->nullable();
            $table->timestamps();

            $table->unique('idempotency_key', 'withdrawals_idempotency_key_unique');
            $table->index(['user_id', 'status'], 'withdrawals_user_status_index');
            $table->index(['status', 'processing_started_at'], 'withdrawals_status_processing_index');
            $table->index(['wallet_id', 'status'], 'withdrawals_wallet_status_index');
        });

        MigrationChecks::mysql('ALTER TABLE withdrawals ADD CONSTRAINT withdrawals_amount_positive CHECK (amount > 0)');
        MigrationChecks::mysql('ALTER TABLE withdrawals ADD CONSTRAINT withdrawals_retry_count_limit CHECK (retry_count <= 255)');
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
