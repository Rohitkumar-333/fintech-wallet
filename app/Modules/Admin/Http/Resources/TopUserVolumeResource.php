<?php

namespace App\Modules\Admin\Http\Resources;

use App\Shared\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TopUserVolumeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->user_id,
            'name' => $this->name,
            'email' => $this->email,
            'total_volume' => Money::format((string) $this->total_volume),
            'transaction_count' => (int) $this->transaction_count,
        ];
    }
}
