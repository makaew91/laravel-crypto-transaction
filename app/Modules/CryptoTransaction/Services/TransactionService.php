<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Services;

use App\Modules\CryptoTransaction\Contracts\TransactionRepositoryInterface;
use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use App\Modules\CryptoTransaction\Events\TransactionCreated;
use App\Modules\CryptoTransaction\Events\TransactionStatusChanged;
use App\Modules\CryptoTransaction\Exceptions\DuplicateTransactionException;
use App\Modules\CryptoTransaction\Exceptions\TransactionNotFoundException;
use App\Modules\CryptoTransaction\Exceptions\InvalidTransactionStateException;
use App\Modules\CryptoTransaction\Jobs\ProcessTransactionJob;
use App\Modules\CryptoTransaction\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Class TransactionService
 * 
 * Сервис для управления транзакциями.
 * Следуя Single Responsibility Principle: только бизнес-логика транзакций.
 * Использует Dependency Injection для следования Dependency Inversion Principle.
 */
class TransactionService
{
    public function __construct(
        private readonly TransactionRepositoryInterface $repository,
        private readonly TransactionValidationService $validationService,
    ) {}

    /**
     * Создать новую транзакцию и поставить в очередь на обработку
     * 
     * @throws DuplicateTransactionException
     */
    public function createTransaction(TransactionDTO $dto): Transaction
    {
        // Валидация данных транзакции
        $this->validationService->validate($dto);

        // Проверка на дубликат
        $duplicate = $this->repository->findDuplicate($dto);
        if ($duplicate !== null) {
            throw new DuplicateTransactionException(
                'Похожая транзакция уже существует',
                $duplicate->id
            );
        }

        return DB::transaction(function () use ($dto) {
            // Создаём транзакцию в БД
            $transaction = $this->repository->create($dto);

            // Логируем создание
            Log::channel('transactions')->info('Транзакция создана', [
                'transaction_id' => $transaction->id,
                'user_id' => $transaction->user_id,
                'type' => $transaction->type,
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
            ]);

            // Отправляем событие
            event(new TransactionCreated($transaction));

            // Ставим в очередь на обработку
            ProcessTransactionJob::dispatch($transaction->id)
                ->onQueue('transactions');

            return $transaction;
        });
    }

    /**
     * Получить транзакцию по ID
     * 
     * @throws TransactionNotFoundException
     */
    public function getTransaction(int $id): Transaction
    {
        $transaction = $this->repository->findById($id);

        if ($transaction === null) {
            throw new TransactionNotFoundException("Транзакция #{$id} не найдена");
        }

        return $transaction;
    }

    /**
     * Получить транзакцию по хешу
     * 
     * @throws TransactionNotFoundException
     */
    public function getTransactionByHash(string $hash): Transaction
    {
        $transaction = $this->repository->findByHash($hash);

        if ($transaction === null) {
            throw new TransactionNotFoundException("Транзакция с хешем {$hash} не найдена");
        }

        return $transaction;
    }

    /**
     * Получить транзакции пользователя
     */
    public function getUserTransactions(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getByUserId($userId, $perPage);
    }

    /**
     * Отменить транзакцию
     * 
     * @throws TransactionNotFoundException
     * @throws InvalidTransactionStateException
     */
    public function cancelTransaction(int $id, string $reason = ''): Transaction
    {
        $transaction = $this->getTransaction($id);

        if (!$transaction->isCancellable()) {
            throw new InvalidTransactionStateException(
                "Невозможно отменить транзакцию в статусе '{$transaction->status}'"
            );
        }

        $oldStatus = $transaction->status;

        $this->repository->updateStatus(
            $id,
            TransactionStatus::CANCELLED->value,
            $reason ?: null
        );

        // Обновляем модель
        $transaction->refresh();

        // Отправляем событие смены статуса
        event(new TransactionStatusChanged(
            $transaction,
            $oldStatus,
            TransactionStatus::CANCELLED->value
        ));

        Log::channel('transactions')->info('Транзакция отменена', [
            'transaction_id' => $id,
            'reason' => $reason,
        ]);

        return $transaction;
    }

    /**
     * Обновить статус транзакции
     */
    public function updateStatus(
        int $id,
        TransactionStatus $status,
        ?string $errorMessage = null
    ): Transaction {
        $transaction = $this->getTransaction($id);
        $oldStatus = $transaction->status;

        $this->repository->updateStatus($id, $status->value, $errorMessage);

        $transaction->refresh();

        // Отправляем событие только если статус изменился
        if ($oldStatus !== $status->value) {
            event(new TransactionStatusChanged($transaction, $oldStatus, $status->value));
        }

        return $transaction;
    }

    /**
     * Установить хеш транзакции после отправки в блокчейн
     */
    public function setTransactionHash(int $id, string $txHash): Transaction
    {
        $this->repository->setTxHash($id, $txHash);

        $transaction = $this->getTransaction($id);

        Log::channel('transactions')->info('Хеш транзакции установлен', [
            'transaction_id' => $id,
            'tx_hash' => $txHash,
        ]);

        return $transaction;
    }

    /**
     * Обновить количество подтверждений
     */
    public function updateConfirmations(int $id, int $confirmations): void
    {
        $this->repository->updateConfirmations($id, $confirmations);
    }

    /**
     * Завершить транзакцию успешно
     */
    public function completeTransaction(int $id, ?string $txHash = null): Transaction
    {
        if ($txHash !== null) {
            $this->repository->setTxHash($id, $txHash);
        }

        return $this->updateStatus($id, TransactionStatus::COMPLETED);
    }

    /**
     * Отметить транзакцию как проваленную
     */
    public function failTransaction(int $id, string $errorMessage): Transaction
    {
        return $this->updateStatus($id, TransactionStatus::FAILED, $errorMessage);
    }
}

