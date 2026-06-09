<?php

namespace App\Modules\Wallet\Http\Resources;

use App\Modules\Ledger\Models\WalletLedger;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletLedgerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_uuid' => $this->transaction_uuid,
            'transaction_type' => $this->transaction_type?->value,
            'debit_credit' => $this->debit_credit,
            'amount' => (string) $this->amount,
            'opening_balance' => (string) $this->opening_balance,
            'closing_balance' => (string) $this->closing_balance,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'status' => $this->status,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
