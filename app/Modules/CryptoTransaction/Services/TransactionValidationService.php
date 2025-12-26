<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Services;

use App\Modules\CryptoTransaction\Contracts\BlockchainGatewayInterface;
use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\Exceptions\InvalidAddressException;
use App\Modules\CryptoTransaction\Exceptions\InsufficientBalanceException;
use App\Modules\CryptoTransaction\Exceptions\ValidationException;

/**
 * Class TransactionValidationService
 * 
 * Сервис валидации транзакций.
 */
class TransactionValidationService
{
    private const MIN_AMOUNT = '0.00000001';
    private const MAX_AMOUNT = '1000000000';

    public function __construct(
        private readonly BlockchainGatewayFactory $gatewayFactory,
    ) {}

    /**
     * Полная валидация транзакции
     * 
     * @throws ValidationException
     * @throws InvalidAddressException
     * @throws InsufficientBalanceException
     */
    public function validate(TransactionDTO $dto): void
    {
        $this->validateAmount($dto->amount);
        $this->validateAddresses($dto);
        $this->validateBalance($dto);
    }

    /**
     * Валидация суммы
     * 
     * @throws ValidationException
     */
    private function validateAmount(string $amount): void
    {
        if (!is_numeric($amount)) {
            throw new ValidationException('Сумма должна быть числом');
        }

        if (bccomp($amount, self::MIN_AMOUNT, 18) < 0) {
            throw new ValidationException(
                sprintf('Минимальная сумма транзакции: %s', self::MIN_AMOUNT)
            );
        }

        if (bccomp($amount, self::MAX_AMOUNT, 18) > 0) {
            throw new ValidationException(
                sprintf('Максимальная сумма транзакции: %s', self::MAX_AMOUNT)
            );
        }
    }

    /**
     * Валидация адресов
     * 
     * @throws InvalidAddressException
     */
    private function validateAddresses(TransactionDTO $dto): void
    {
        $gateway = $this->gatewayFactory->make($dto->network);

        if (!$gateway->validateAddress($dto->fromAddress)) {
            throw new InvalidAddressException(
                'Неверный адрес отправителя',
                $dto->fromAddress
            );
        }

        if (!$gateway->validateAddress($dto->toAddress)) {
            throw new InvalidAddressException(
                'Неверный адрес получателя',
                $dto->toAddress
            );
        }

        if ($dto->fromAddress === $dto->toAddress) {
            throw new InvalidAddressException(
                'Адреса отправителя и получателя совпадают',
                $dto->toAddress
            );
        }
    }

    /**
     * Проверка баланса
     * 
     * @throws InsufficientBalanceException
     */
    private function validateBalance(TransactionDTO $dto): void
    {
        // Для депозитов проверка баланса не нужна
        if ($dto->type === 'deposit') {
            return;
        }

        $gateway = $this->gatewayFactory->make($dto->network);
        $balance = $gateway->getBalance($dto->fromAddress);

        if (!$balance->hasSufficientBalance($dto->amount)) {
            throw new InsufficientBalanceException(
                'Недостаточно средств',
                $balance->balance,
                $dto->amount
            );
        }
    }
}

