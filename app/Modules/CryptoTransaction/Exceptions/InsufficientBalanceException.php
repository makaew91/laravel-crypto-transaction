<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Exceptions;

/**
 * Исключение: недостаточно средств
 */
class InsufficientBalanceException extends TransactionException
{
    protected string $errorCode = 'INSUFFICIENT_BALANCE';

    public function __construct(
        string $message,
        private readonly string $availableBalance,
        private readonly string $requiredAmount,
    ) {
        parent::__construct($message);
    }

    public function getAvailableBalance(): string
    {
        return $this->availableBalance;
    }

    public function getRequiredAmount(): string
    {
        return $this->requiredAmount;
    }
}

