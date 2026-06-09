<?php

use Database\Support\MigrationChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_TYPES = [
        'wallet_topup',
        'order_payment',
        'withdrawal_request',
        'withdrawal_processed',
        'withdrawal_reversed',
        'refund',
    ];

    public function up(): void
    {
        $this->remapLegacyValues();

        MigrationChecks::mysql(sprintf(
            "ALTER TABLE wallet_ledgers MODIFY transaction_type ENUM('%s') NOT NULL",
            implode("','", self::NEW_TYPES),
        ));
    }

    public function down(): void
    {
        $this->remapToLegacyValues();

        MigrationChecks::mysql(
            "ALTER TABLE wallet_ledgers MODIFY transaction_type ENUM(
                'topup',
                'withdrawal',
                'order_payment',
                'order_refund',
                'balance_lock',
                'balance_unlock',
                'adjustment'
            ) NOT NULL",
        );
    }

    private function remapLegacyValues(): void
    {
        $map = [
            'topup' => 'wallet_topup',
            'order_refund' => 'refund',
            'withdrawal' => 'withdrawal_request',
            'balance_lock' => 'withdrawal_request',
            'balance_unlock' => 'withdrawal_reversed',
            'adjustment' => 'refund',
        ];

        foreach ($map as $from => $to) {
            DB::table('wallet_ledgers')
                ->where('transaction_type', $from)
                ->update(['transaction_type' => $to]);
        }
    }

    private function remapToLegacyValues(): void
    {
        $map = [
            'wallet_topup' => 'topup',
            'refund' => 'order_refund',
            'withdrawal_request' => 'withdrawal',
            'withdrawal_processed' => 'withdrawal',
            'withdrawal_reversed' => 'balance_unlock',
        ];

        foreach ($map as $from => $to) {
            DB::table('wallet_ledgers')
                ->where('transaction_type', $from)
                ->update(['transaction_type' => $to]);
        }
    }
};
