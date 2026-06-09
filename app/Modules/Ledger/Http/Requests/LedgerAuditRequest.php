<?php

namespace App\Modules\Ledger\Http\Requests;

use App\Modules\Ledger\Enums\LedgerStatus;
use App\Modules\Ledger\Enums\LedgerTransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LedgerAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'wallet_id' => ['nullable', 'integer', 'exists:wallets,id'],
            'transaction_uuid' => ['nullable', 'uuid'],
            'transaction_type' => ['nullable', Rule::enum(LedgerTransactionType::class)],
            'status' => ['nullable', Rule::enum(LedgerStatus::class)],
            'reference_type' => ['nullable', 'string', 'max:100'],
            'reference_id' => ['nullable', 'integer'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
