<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Contracts;

use App\Modules\CryptoTransaction\DTO\BlockchainTransactionDTO;
use App\Modules\CryptoTransaction\DTO\WalletBalanceDTO;

/**
 * Interface BlockchainGatewayInterface
 * 
 * Абстракция для работы с различными блокчейнами.
 */
interface BlockchainGatewayInterface
{
    /**
     * Отправить транзакцию в блокчейн
     */
    public function sendTransaction(BlockchainTransactionDTO $transaction): string;

    /**
     * Получить статус транзакции по хешу
     */
    public function getTransactionStatus(string $hash): string;

    /**
     * Получить количество подтверждений транзакции
     */
    public function getConfirmations(string $hash): int;

    /**
     * Получить баланс кошелька
     */
    public function getBalance(string $address): WalletBalanceDTO;

    /**
     * Проверить валидность адреса
     */
    public function validateAddress(string $address): bool;

    /**
     * Получить название поддерживаемой сети
     */
    public function getNetworkName(): string;

    /**
     * Получить символ криптовалюты
     */
    public function getCurrencySymbol(): string;
}

