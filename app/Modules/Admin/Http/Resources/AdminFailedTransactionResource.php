<?php

namespace App\Modules\Admin\Http\Resources;

use App\Shared\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminFailedTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'source_type' => $this->source_type,
            'id' => $this->id,
            'wallet_id' => $this->wallet_id,
            'transaction_uuid' => $this->transaction_uuid,
            'transaction_type' => $this->transaction_type ?: null,
            'amount' => Money::format((string) $this->amount),
            'status' => $this->status,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'metadata' => $this->decodeMetadata($this->metadata),
            'created_at' => $this->created_at,
        ];
    }

    private function decodeMetadata(mixed $metadata): mixed
    {
        if (is_string($metadata)) {
            return json_decode($metadata, true);
        }

        return $metadata;
    }
}
