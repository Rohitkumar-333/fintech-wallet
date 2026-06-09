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
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('available_balance', 19, 4)->default(0);
            $table->decimal('locked_balance', 19, 4)->default(0);
            $table->unsignedBigInteger('version')->default(0);
            $table->enum('status', ['active', 'frozen', 'closed'])->default('active');
            $table->char('currency', 3)->default('USD');
            $table->timestamps();

            $table->unique('user_id', 'wallets_user_id_unique');
            $table->index('status', 'wallets_status_index');
        });

        MigrationChecks::mysql('ALTER TABLE wallets ADD CONSTRAINT wallets_available_balance_non_negative CHECK (available_balance >= 0)');
        MigrationChecks::mysql('ALTER TABLE wallets ADD CONSTRAINT wallets_locked_balance_non_negative CHECK (locked_balance >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
