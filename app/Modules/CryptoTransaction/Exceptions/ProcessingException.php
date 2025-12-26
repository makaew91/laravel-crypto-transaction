<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Exceptions;

/**
 * Исключение: ошибка обработки транзакции
 */
class ProcessingException extends TransactionException
{
    protected string $errorCode = 'PROCESSING_ERROR';
}

