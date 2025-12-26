<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Contracts;

use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Interface TransactionRepositoryInterface
 * 
 * определяем минимально необходимый контракт для работы с транзакциями.
 */
interface TransactionRepositoryInterface
{
    /**
     * Найти транзакцию по ID
     */
    public function findById(int $id): ?Transaction;

    /**
     * Найти транзакцию по внешнему хешу
     */
    public function findByHash(string $hash): ?Transaction;

    /**
     * Получить транзакции пользователя с пагинацией
     */
    public function getByUserId(int $userId, int $perPage = 15): LengthAwarePaginator;

    /**
     * Получить pending транзакции для обработки
     */
    public function getPendingTransactions(int $limit = 100): Collection;

    /**
     * Создать новую транзакцию
     */
    public function create(TransactionDTO $dto): Transaction;

    /**
     * Обновить статус транзакции
     */
    public function updateStatus(int $id, string $status, ?string $errorMessage = null): bool;

    /**
     * Обновить транзакцию по DTO
     */
    public function update(int $id, TransactionDTO $dto): bool;
}

