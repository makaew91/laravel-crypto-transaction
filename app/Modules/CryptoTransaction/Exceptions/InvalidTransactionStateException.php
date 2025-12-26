<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Exceptions;

/**
 * Исключение: недопустимое состояние транзакции
 */
class InvalidTransactionStateException extends TransactionException
{
    protected string $errorCode = 'INVALID_TRANSACTION_STATE';
}

