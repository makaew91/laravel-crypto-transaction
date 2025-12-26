<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Exceptions;

/**
 * Исключение: неподдерживаемая сеть
 */
class UnsupportedNetworkException extends TransactionException
{
    protected string $errorCode = 'UNSUPPORTED_NETWORK';
}

