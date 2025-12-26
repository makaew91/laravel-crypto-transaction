<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\DTO;

/**
 * Class BlockchainTransactionDTO
 * 
 * DTO для отправки транзакции в блокчейн.
 */
final readonly class BlockchainTransactionDTO
{
    public function __construct(
        public string $fromAddress,
        public string $toAddress,
        public string $amount,
        public ?string $privateKey,
        public ?string $memo = null,
        public ?string $gasLimit = null,
        public ?string $gasPrice = null,
        public ?int $nonce = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            fromAddress: $data['from_address'],
            toAddress: $data['to_address'],
            amount: $data['amount'],
            privateKey: $data['private_key'] ?? null,
            memo: $data['memo'] ?? null,
            gasLimit: $data['gas_limit'] ?? null,
            gasPrice: $data['gas_price'] ?? null,
            nonce: isset($data['nonce']) ? (int) $data['nonce'] : null,
        );
    }
}

