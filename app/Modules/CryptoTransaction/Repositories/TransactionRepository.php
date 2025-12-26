<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Repositories;

use App\Modules\CryptoTransaction\Contracts\TransactionRepositoryInterface;
use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use App\Modules\CryptoTransaction\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Class TransactionRepository
 * 
 * Реализация репозитория для работы с транзакциями.
 */
class TransactionRepository implements TransactionRepositoryInterface
{
    public function __construct(
        private readonly Transaction $model
    ) {}

    /**
     * @inheritDoc
     */
    public function findById(int $id): ?Transaction
    {
        return $this->model->find($id);
    }

    /**
     * @inheritDoc
     */
    public function findByHash(string $hash): ?Transaction
    {
        return $this->model
            ->where('tx_hash', $hash)
            ->first();
    }

    /**
     * @inheritDoc
     */
    public function getByUserId(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * @inheritDoc
     */
    public function getPendingTransactions(int $limit = 100): Collection
    {
        return $this->model
            ->pending()
            ->orderBy('created_at')
            ->limit($limit)
            ->lockForUpdate()
            ->get();
    }

    /**
     * Получить транзакции, ожидающие подтверждения
     */
    public function getConfirmingTransactions(int $limit = 100): Collection
    {
        return $this->model
            ->where('status', TransactionStatus::CONFIRMING->value)
            ->whereNotNull('tx_hash')
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @inheritDoc
     */
    public function create(TransactionDTO $dto): Transaction
    {
        return $this->model->create([
            'user_id' => $dto->userId,
            'type' => $dto->type,
            'currency' => $dto->currency,
            'network' => $dto->network,
            'amount' => $dto->amount,
            'from_address' => $dto->fromAddress,
            'to_address' => $dto->toAddress,
            'status' => $dto->status,
            'tx_hash' => $dto->txHash,
            'memo' => $dto->memo,
            'fee' => $dto->fee,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function updateStatus(int $id, string $status, ?string $errorMessage = null): bool
    {
        $data = ['status' => $status];

        if ($errorMessage !== null) {
            $data['error_message'] = $errorMessage;
        }

        $finalStatuses = [
            TransactionStatus::COMPLETED->value,
            TransactionStatus::FAILED->value,
            TransactionStatus::CANCELLED->value,
        ];

        if (in_array($status, $finalStatuses, true)) {
            $data['processed_at'] = now();
        }

        return $this->model
            ->where('id', $id)
            ->update($data) > 0;
    }

    /**
     * @inheritDoc
     */
    public function update(int $id, TransactionDTO $dto): bool
    {
        return $this->model
            ->where('id', $id)
            ->update($dto->toArray()) > 0;
    }

    /**
     * Обновить количество подтверждений
     */
    public function updateConfirmations(int $id, int $confirmations): bool
    {
        return $this->model
            ->where('id', $id)
            ->update(['confirmations' => $confirmations]) > 0;
    }

    /**
     * Установить хеш транзакции
     */
    public function setTxHash(int $id, string $txHash): bool
    {
        return $this->model
            ->where('id', $id)
            ->update([
                'tx_hash' => $txHash,
                'status' => TransactionStatus::PROCESSING->value,
            ]) > 0;
    }

    /**
     * Получить статистику транзакций пользователя
     */
    public function getUserStatistics(int $userId): array
    {
        return $this->model
            ->where('user_id', $userId)
            ->select([
                DB::raw('COUNT(*) as total_count'),
                DB::raw('SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed_count'),
                DB::raw('SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_count'),
                DB::raw('SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed_count'),
            ])
            ->first()
            ?->toArray() ?? [];
    }

    /**
     * Найти дублирующуюся транзакцию
     */
    public function findDuplicate(TransactionDTO $dto, int $withinMinutes = 5): ?Transaction
    {
        return $this->model
            ->where('user_id', $dto->userId)
            ->where('type', $dto->type)
            ->where('to_address', $dto->toAddress)
            ->where('amount', $dto->amount)
            ->where('currency', $dto->currency)
            ->where('created_at', '>=', now()->subMinutes($withinMinutes))
            ->whereNotIn('status', [
                TransactionStatus::FAILED->value,
                TransactionStatus::CANCELLED->value,
            ])
            ->first();
    }
}