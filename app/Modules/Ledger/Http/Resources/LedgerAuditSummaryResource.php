<?php

namespace App\Modules\Ledger\Http\Resources;

use App\Modules\Ledger\DTOs\LedgerAuditSummaryDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LedgerAuditSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'wallet_id' => $this->walletId,
            'entry_count' => $this->entryCount,
            'total_credits' => $this->totalCredits,
            'total_debits' => $this->totalDebits,
            'totals_by_type' => $this->totalsByType,
        ];
    }
}
