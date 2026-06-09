<?php

namespace App\Modules\Wallet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TopupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('api')?->can('wallets.topup') ?? false;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $max = (float) config('fintech.limits.max_topup_amount', '100000.0000');
            $amount = (float) $this->input('amount');

            if ($amount > $max) {
                $validator->errors()->add('amount', "Amount cannot exceed {$max}.");
            }
        });
    }
}
