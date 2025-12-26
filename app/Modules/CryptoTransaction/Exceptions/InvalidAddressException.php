<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Exceptions;

/**
 * Исключение: неверный адрес кошелька
 */
class InvalidAddressException extends TransactionException
{
    protected string $errorCode = 'INVALID_ADDRESS';

    public function __construct(
        string $message,
        private readonly string $address,
    ) {
        parent::__construct($message);
    }

    public function getAddress(): string
    {
        return $this->address;
    }
}

