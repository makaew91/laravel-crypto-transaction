<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Http\Requests;

use App\Modules\CryptoTransaction\Services\BlockchainGatewayFactory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class CreateTransactionRequest
 * 
 * Form Request для валидации создания транзакции.
 * Инкапсулирует правила валидации и авторизацию.
 * 
 * @OA\Schema(
 *     schema="CreateTransactionRequest",
 *     required={"type", "currency", "network", "amount", "to_address"},
 *     @OA\Property(property="type", type="string", enum={"deposit", "withdrawal", "transfer"}),
 *     @OA\Property(property="currency", type="string", example="ETH"),
 *     @OA\Property(property="network", type="string", example="ethereum"),
 *     @OA\Property(property="amount", type="string", example="0.5"),
 *     @OA\Property(property="from_address", type="string"),
 *     @OA\Property(property="to_address", type="string"),
 *     @OA\Property(property="memo", type="string")
 * )
 */
class CreateTransactionRequest extends FormRequest
{
    /**
     * Авторизация запроса
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Правила валидации
     */
    public function rules(): array
    {
        $gatewayFactory = app(BlockchainGatewayFactory::class);

        return [
            'type' => [
                'required',
                'string',
                Rule::in(['deposit', 'withdrawal', 'transfer']),
            ],
            'currency' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Z0-9]+$/',
            ],
            'network' => [
                'required',
                'string',
                Rule::in($gatewayFactory->getSupportedNetworks()),
            ],
            'amount' => [
                'required',
                'string',
                'regex:/^\d+(\.\d{1,18})?$/',
                function ($attribute, $value, $fail) {
                    if (bccomp($value, '0', 18) <= 0) {
                        $fail('Сумма должна быть больше нуля');
                    }
                },
            ],
            'from_address' => [
                'required_unless:type,deposit',
                'nullable',
                'string',
                'max:255',
            ],
            'to_address' => [
                'required',
                'string',
                'max:255',
            ],
            'memo' => [
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    /**
     * Кастомные сообщения об ошибках
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Укажите тип транзакции',
            'type.in' => 'Недопустимый тип транзакции',
            'currency.required' => 'Укажите валюту',
            'currency.regex' => 'Неверный формат валюты',
            'network.required' => 'Укажите сеть блокчейна',
            'network.in' => 'Неподдерживаемая сеть блокчейна',
            'amount.required' => 'Укажите сумму',
            'amount.regex' => 'Неверный формат суммы',
            'from_address.required_unless' => 'Укажите адрес отправителя',
            'to_address.required' => 'Укажите адрес получателя',
            'memo.max' => 'Memo не должен превышать 500 символов',
        ];
    }

    /**
     * Подготовка данных перед валидацией
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'currency' => strtoupper($this->input('currency', '')),
            'network' => strtolower($this->input('network', '')),
        ]);
    }

    /**
     * Атрибуты для сообщений об ошибках
     */
    public function attributes(): array
    {
        return [
            'type' => 'тип транзакции',
            'currency' => 'валюта',
            'network' => 'сеть',
            'amount' => 'сумма',
            'from_address' => 'адрес отправителя',
            'to_address' => 'адрес получателя',
            'memo' => 'примечание',
        ];
    }
}

