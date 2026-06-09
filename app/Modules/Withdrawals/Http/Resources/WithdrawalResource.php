<?php

namespace App\Modules\Withdrawals\Http\Resources;

use App\Modules\Withdrawals\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => (string) $this->amount,
            'status' => $this->status?->value,
            'transaction_uuid' => $this->transaction_uuid,
            'payout_details' => $this->payout_details,
            'retry_count' => $this->retry_count,
            'processing_started_at' => $this->processing_started_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
