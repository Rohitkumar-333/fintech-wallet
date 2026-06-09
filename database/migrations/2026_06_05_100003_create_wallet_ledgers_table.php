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
        Schema::create('wallet_ledgers', function (Blueprint $table) {
            $table->id();
            $table->uuid('transaction_uuid');
            $table->foreignId('wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->enum('transaction_type', [
                'wallet_topup',
                'order_payment',
                'withdrawal_request',
                'withdrawal_processed',
                'withdrawal_reversed',
                'refund',
            ]);
            $table->enum('debit_credit', ['debit', 'credit']);
            $table->decimal('amount', 19, 4);
            $table->decimal('opening_balance', 19, 4);
            $table->decimal('closing_balance', 19, 4);
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->enum('status', ['pending', 'completed', 'failed', 'reversed'])->default('completed');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['wallet_id', 'created_at', 'id'], 'wallet_ledgers_wallet_history_index');
            $table->index('transaction_uuid', 'wallet_ledgers_transaction_uuid_index');
            $table->index(['reference_type', 'reference_id'], 'wallet_ledgers_reference_index');
            $table->index('status', 'wallet_ledgers_status_index');
            $table->index(['transaction_type', 'created_at'], 'wallet_ledgers_type_created_index');
        });

        MigrationChecks::mysql('ALTER TABLE wallet_ledgers ADD CONSTRAINT wallet_ledgers_amount_positive CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_ledgers');
    }
};
