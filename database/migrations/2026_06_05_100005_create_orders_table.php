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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 32);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('total_amount', 19, 4);
            $table->enum('status', ['pending', 'paid', 'cancelled', 'refunded', 'failed'])->default('pending');
            $table->string('idempotency_key', 255)->nullable();
            $table->uuid('transaction_uuid')->nullable();
            $table->timestamps();

            $table->unique('order_number', 'orders_order_number_unique');
            $table->unique('idempotency_key', 'orders_idempotency_key_unique');
            $table->index(['user_id', 'created_at'], 'orders_user_created_index');
            $table->index('status', 'orders_status_index');
            $table->index('transaction_uuid', 'orders_transaction_uuid_index');
        });

        MigrationChecks::mysql('ALTER TABLE orders ADD CONSTRAINT orders_total_amount_non_negative CHECK (total_amount >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
