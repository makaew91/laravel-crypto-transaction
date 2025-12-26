<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Http\Resources;

use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Class TransactionResource
 * 
 * API Resource для форматирования ответа транзакции.
 * Инкапсулирует логику сериализации.
 * 
 * @mixin \App\Modules\CryptoTransaction\Models\Transaction
 */
class TransactionResource extends JsonResource
{
    /**
     * Преобразование ресурса в массив
     */
    public function toArray(Request $request): array
    {
        $status = TransactionStatus::from($this->status);

        return [
            'id' => $this->id,
            'type' => $this->type,
            'currency' => $this->currency,
            'network' => $this->network,
            'amount' => $this->formatAmount($this->amount),
            'from_address' => $this->maskAddress($this->from_address),
            'to_address' => $this->maskAddress($this->to_address),
            'status' => [
                'code' => $this->status,
                'label' => $status->getLabel(),
                'css_class' => $status->getCssClass(),
                'is_final' => $status->isFinal(),
                'is_cancellable' => $status->isCancellable(),
            ],
            'tx_hash' => $this->tx_hash,
            'memo' => $this->memo,
            'confirmations' => $this->confirmations,
            'fee' => $this->when($this->fee !== null, fn () => $this->formatAmount($this->fee)),
            'error_message' => $this->when(
                $this->status === TransactionStatus::FAILED->value,
                $this->error_message
            ),
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            
            // Дополнительные поля для UI
            'explorer_url' => $this->when(
                $this->tx_hash !== null,
                fn () => $this->getExplorerUrl()
            ),
        ];
    }

    /**
     * Форматирование суммы для отображения
     */
    private function formatAmount(?string $amount): ?array
    {
        if ($amount === null) {
            return null;
        }

        return [
            'raw' => $amount,
            'formatted' => rtrim(rtrim(number_format((float) $amount, 8), '0'), '.'),
        ];
    }

    /**
     * Маскирование адреса для безопасности
     */
    private function maskAddress(?string $address): ?string
    {
        if ($address === null || strlen($address) < 20) {
            return $address;
        }

        return substr($address, 0, 10) . '...' . substr($address, -8);
    }

    /**
     * Получить ссылку на explorer
     */
    private function getExplorerUrl(): ?string
    {
        if ($this->tx_hash === null) {
            return null;
        }

        $explorers = [
            'ethereum' => 'https://etherscan.io/tx/',
            'bsc' => 'https://bscscan.com/tx/',
            'polygon' => 'https://polygonscan.com/tx/',
            'bitcoin' => 'https://blockchair.com/bitcoin/transaction/',
            'tron' => 'https://tronscan.org/#/transaction/',
        ];

        $baseUrl = $explorers[strtolower($this->network)] ?? null;

        return $baseUrl ? $baseUrl . $this->tx_hash : null;
    }
}

