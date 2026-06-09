<?php

namespace App\Modules\Withdrawals\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CreateWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->can('withdrawals.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'payout_details' => ['required', 'array'],
            'payout_details.account_number' => ['required', 'string', 'max:50'],
            'payout_details.bank_code' => ['required', 'string', 'max:20'],
            'payout_details.account_name' => ['required', 'string', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $minimum = (float) config('fintech.limits.withdrawal_min_amount', '10.0000');
            $amount = (float) $this->input('amount');

            if ($amount < $minimum) {
                $validator->errors()->add('amount', "Amount must be at least {$minimum}.");
            }
        });
    }
}
