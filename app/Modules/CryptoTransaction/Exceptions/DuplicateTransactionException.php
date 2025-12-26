<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Exceptions;

/**
 * Исключение: дублирующаяся транзакция
 */
class DuplicateTransactionException extends TransactionException
{
    protected string $errorCode = 'DUPLICATE_TRANSACTION';

    public function __construct(
        string $message,
        private readonly int $existingTransactionId,
    ) {
        parent::__construct($message);
    }

    public function getExistingTransactionId(): int
    {
        return $this->existingTransactionId;
    }
}

