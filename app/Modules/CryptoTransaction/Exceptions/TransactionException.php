<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Exceptions;

use Exception;

/**
 * Base exception для модуля транзакций
 */
abstract class TransactionException extends Exception
{
    protected string $errorCode = 'TRANSACTION_ERROR';

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}

