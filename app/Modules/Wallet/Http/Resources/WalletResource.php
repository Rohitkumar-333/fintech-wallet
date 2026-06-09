<?php

namespace App\Modules\Wallet\Http\Resources;

use App\Modules\Wallet\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'currency' => $this->currency,
            'status' => $this->status,
            'available_balance' => (string) $this->available_balance,
            'locked_balance' => (string) $this->locked_balance,
            'version' => $this->version,
        ];
    }
}
