<?php

namespace App\Modules\Wallet\Http\Resources;

use App\Modules\Ledger\DTOs\LedgerResultDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TopupResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'transaction_uuid' => $this->transactionUuid,
            'available_balance' => $this->availableBalanceAfter,
            'ledger' => new WalletLedgerResource($this->ledgerEntry),
        ];
    }
}
