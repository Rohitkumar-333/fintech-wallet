<?php

namespace App\Modules\Admin\Http\Resources;

use App\Modules\Admin\DTOs\WalletBalanceReportDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletBalanceReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'total_available' => $this->totalAvailable,
            'total_locked' => $this->totalLocked,
            'total_balance' => $this->totalBalance,
            'wallet_count' => $this->walletCount,
        ];
    }
}
