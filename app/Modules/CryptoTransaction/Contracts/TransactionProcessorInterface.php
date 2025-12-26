<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Contracts;

use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\DTO\ProcessingResultDTO;

/**
 * Interface TransactionProcessorInterface
 * 
 * Абстракция для обработчиков различных типов транзакций.
 */
interface TransactionProcessorInterface
{
    /**
     * Проверить, поддерживает ли процессор данный тип транзакции
     */
    public function supports(string $transactionType): bool;

    /**
     * Обработать транзакцию
     */
    public function process(TransactionDTO $transaction): ProcessingResultDTO;

    /**
     * Валидировать транзакцию перед обработкой
     */
    public function validate(TransactionDTO $transaction): bool;

    /**
     * Получить приоритет процессора (для сортировки)
     */
    public function getPriority(): int;
}