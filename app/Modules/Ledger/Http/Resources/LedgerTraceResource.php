<?php

namespace App\Modules\Ledger\Http\Resources;

use App\Modules\Ledger\DTOs\LedgerTraceDTO;
use App\Modules\Wallet\Http\Resources\WalletLedgerResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LedgerTraceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'transaction_uuid' => $this->transactionUuid,
            'entry_count' => $this->entries->count(),
            'entries' => WalletLedgerResource::collection($this->entries),
        ];
    }
}
