<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\DTO;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * Class TransactionDTO
 * 
 * Data Transfer Object для передачи данных транзакции между слоями.
 * Следуя Single Responsibility Principle (SOLID-S): только хранение данных.
 * Immutable объект для безопасности и предсказуемости.
 */
final readonly class TransactionDTO implements Arrayable, JsonSerializable
{
    public function __construct(
        public ?int $id,
        public int $userId,
        public string $type,
        public string $currency,
        public string $network,
        public string $amount,
        public string $fromAddress,
        public string $toAddress,
        public string $status,
        public ?string $txHash = null,
        public ?string $memo = null,
        public ?int $confirmations = null,
        public ?string $fee = null,
        public ?string $errorMessage = null,
        public ?\DateTimeImmutable $processedAt = null,
        public ?\DateTimeImmutable $createdAt = null,
    ) {}

    /**
     * Создать DTO из массива данных
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            userId: (int) $data['user_id'],
            type: $data['type'],
            currency: $data['currency'],
            network: $data['network'],
            amount: $data['amount'],
            fromAddress: $data['from_address'],
            toAddress: $data['to_address'],
            status: $data['status'] ?? TransactionStatus::PENDING->value,
            txHash: $data['tx_hash'] ?? null,
            memo: $data['memo'] ?? null,
            confirmations: isset($data['confirmations']) ? (int) $data['confirmations'] : null,
            fee: $data['fee'] ?? null,
            errorMessage: $data['error_message'] ?? null,
            processedAt: isset($data['processed_at']) 
                ? new \DateTimeImmutable($data['processed_at']) 
                : null,
            createdAt: isset($data['created_at']) 
                ? new \DateTimeImmutable($data['created_at']) 
                : null,
        );
    }

    /**
     * Создать новый DTO с обновлённым статусом
     */
    public function withStatus(string $status): self
    {
        return new self(
            id: $this->id,
            userId: $this->userId,
            type: $this->type,
            currency: $this->currency,
            network: $this->network,
            amount: $this->amount,
            fromAddress: $this->fromAddress,
            toAddress: $this->toAddress,
            status: $status,
            txHash: $this->txHash,
            memo: $this->memo,
            confirmations: $this->confirmations,
            fee: $this->fee,
            errorMessage: $this->errorMessage,
            processedAt: $this->processedAt,
            createdAt: $this->createdAt,
        );
    }

    /**
     * Создать новый DTO с хешем транзакции
     */
    public function withTxHash(string $hash): self
    {
        return new self(
            id: $this->id,
            userId: $this->userId,
            type: $this->type,
            currency: $this->currency,
            network: $this->network,
            amount: $this->amount,
            fromAddress: $this->fromAddress,
            toAddress: $this->toAddress,
            status: $this->status,
            txHash: $hash,
            memo: $this->memo,
            confirmations: $this->confirmations,
            fee: $this->fee,
            errorMessage: $this->errorMessage,
            processedAt: $this->processedAt,
            createdAt: $this->createdAt,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'type' => $this->type,
            'currency' => $this->currency,
            'network' => $this->network,
            'amount' => $this->amount,
            'from_address' => $this->fromAddress,
            'to_address' => $this->toAddress,
            'status' => $this->status,
            'tx_hash' => $this->txHash,
            'memo' => $this->memo,
            'confirmations' => $this->confirmations,
            'fee' => $this->fee,
            'error_message' => $this->errorMessage,
            'processed_at' => $this->processedAt?->format('Y-m-d H:i:s'),
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}

