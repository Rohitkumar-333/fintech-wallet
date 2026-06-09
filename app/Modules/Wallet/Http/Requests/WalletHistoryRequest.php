<?php

namespace App\Modules\Wallet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WalletHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->can('wallets.view-ledger') ?? false;
    }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
