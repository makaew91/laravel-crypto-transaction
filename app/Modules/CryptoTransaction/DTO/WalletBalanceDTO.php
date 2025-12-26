<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\DTO;

/**
 * Class WalletBalanceDTO
 * 
 * DTO для баланса криптокошелька.
 */
final readonly class WalletBalanceDTO
{
    public function __construct(
        public string $address,
        public string $balance,
        public string $currency,
        public string $network,
        public ?string $pendingBalance = null,
        public ?\DateTimeImmutable $updatedAt = null,
    ) {}

    /**
     * Получить доступный баланс (за вычетом pending)
     */
    public function getAvailableBalance(): string
    {
        if ($this->pendingBalance === null) {
            return $this->balance;
        }

        return bcsub($this->balance, $this->pendingBalance, 18);
    }

    /**
     * Проверить, достаточно ли баланса для суммы
     */
    public function hasSufficientBalance(string $amount): bool
    {
        return bccomp($this->getAvailableBalance(), $amount, 18) >= 0;
    }
}