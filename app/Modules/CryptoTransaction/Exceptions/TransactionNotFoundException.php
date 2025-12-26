<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Exceptions;

/**
 * Исключение: транзакция не найдена
 */
class TransactionNotFoundException extends TransactionException
{
    protected string $errorCode = 'TRANSACTION_NOT_FOUND';
}

