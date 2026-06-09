<?php

namespace App\Modules\Withdrawals\Models;

use App\Models\User;
use App\Modules\Wallet\Models\Wallet;
use App\Modules\Withdrawals\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    protected $fillable = [
        'user_id',
        'wallet_id',
        'amount',
        'status',
        'retry_count',
        'processing_started_at',
        'idempotency_key',
        'transaction_uuid',
        'payout_details',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'status' => WithdrawalStatus::class,
            'retry_count' => 'integer',
            'processing_started_at' => 'datetime',
            'payout_details' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function isPending(): bool
    {
        return $this->status === WithdrawalStatus::Pending;
    }

    public function isProcessing(): bool
    {
        return $this->status === WithdrawalStatus::Processing;
    }
}
