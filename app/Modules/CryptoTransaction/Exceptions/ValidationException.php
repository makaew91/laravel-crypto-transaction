<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Exceptions;

/**
 * Исключение: ошибка валидации
 */
class ValidationException extends TransactionException
{
    protected string $errorCode = 'VALIDATION_ERROR';
}

