<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Class CancelTransactionRequest
 * 
 * Form Request для отмены транзакции.
 */
class CancelTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.max' => 'Причина отмены не должна превышать 500 символов',
        ];
    }
}

