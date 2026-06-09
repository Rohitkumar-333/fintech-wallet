<?php

namespace App\Modules\Wallet\Http\Resources;

use App\Modules\Wallet\DTOs\WalletBalanceDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletBalanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'wallet_id' => $this->walletId,
            'currency' => $this->currency,
            'available_balance' => $this->availableBalance,
            'locked_balance' => $this->lockedBalance,
            'total_balance' => $this->totalBalance,
            'version' => $this->version,
        ];
    }
}
