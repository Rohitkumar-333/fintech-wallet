<?php

namespace App\Modules\Ledger\Models;

use App\Modules\Ledger\Enums\DebitCredit;
use App\Modules\Ledger\Enums\LedgerStatus;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use App\Modules\Ledger\Exceptions\LedgerImmutableException;
use App\Modules\Wallet\Models\Wallet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletLedger extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(fn () => throw LedgerImmutableException::cannotModify());

        static::deleting(fn () => throw LedgerImmutableException::cannotDelete());
    }

    protected $table = 'wallet_ledgers';

    protected $fillable = [
        'transaction_uuid',
        'wallet_id',
        'transaction_type',
        'debit_credit',
        'amount',
        'opening_balance',
        'closing_balance',
        'reference_type',
        'reference_id',
        'status',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'transaction_type' => LedgerTransactionType::class,
            'debit_credit' => DebitCredit::class,
            'amount' => 'decimal:4',
            'opening_balance' => 'decimal:4',
            'closing_balance' => 'decimal:4',
            'status' => LedgerStatus::class,
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}
