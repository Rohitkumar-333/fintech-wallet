<?php

namespace App\Modules\Idempotency\Models;

use App\Models\User;
use App\Modules\Idempotency\Enums\IdempotencyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdempotencyKey extends Model
{
    protected $fillable = [
        'key',
        'user_id',
        'route',
        'request_hash',
        'response_payload',
        'response_status',
        'status',
        'locked_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'response_payload' => 'array',
            'status' => IdempotencyStatus::class,
            'locked_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === IdempotencyStatus::Completed;
    }

    public function isProcessing(): bool
    {
        return $this->status === IdempotencyStatus::Processing;
    }
}
