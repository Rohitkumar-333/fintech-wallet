<?php

namespace App\Modules\Wallet\Models;

use App\Models\User;
use App\Modules\Ledger\Models\WalletLedger;
use App\Modules\Wallet\Enums\WalletStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'user_id',
        'available_balance',
        'locked_balance',
        'version',
        'status',
        'currency',
    ];

    protected function casts(): array
    {
        return [
            'available_balance' => 'decimal:4',
            'locked_balance' => 'decimal:4',
            'version' => 'integer',
            'status' => WalletStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(WalletLedger::class);
    }

    public function isActive(): bool
    {
        return $this->status === WalletStatus::Active;
    }
}
