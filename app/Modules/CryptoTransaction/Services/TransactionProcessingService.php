<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Services;

use App\Modules\CryptoTransaction\Contracts\TransactionProcessorInterface;
use App\Modules\CryptoTransaction\Contracts\TransactionRepositoryInterface;
use App\Modules\CryptoTransaction\DTO\ProcessingResultDTO;
use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use App\Modules\CryptoTransaction\Events\TransactionCompleted;
use App\Modules\CryptoTransaction\Events\TransactionFailed;
use App\Modules\CryptoTransaction\Exceptions\ProcessingException;
use App\Modules\CryptoTransaction\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Class TransactionProcessingService
 * 
 * Сервис обработки транзакций.
 * Использует Strategy Pattern через TransactionProcessorInterface
 * для поддержки разных типов транзакций.
 * 
 * Open/Closed Principle: открыт для расширения новыми процессорами,
 * закрыт для модификации существующей логики.
 */
class TransactionProcessingService
{
    /** @var Collection<TransactionProcessorInterface> */
    private Collection $processors;

    public function __construct(
        private readonly TransactionRepositoryInterface $repository,
        private readonly TransactionService $transactionService,
        iterable $processors = [],
    ) {
        // Собираем процессоры и сортируем по приоритету
        $this->processors = collect($processors)
            ->sortByDesc(fn (TransactionProcessorInterface $p) => $p->getPriority());
    }

    /**
     * Обработать транзакцию
     * 
     * @throws ProcessingException
     */
    public function process(int $transactionId): ProcessingResultDTO
    {
        $transaction = $this->repository->findById($transactionId);

        if ($transaction === null) {
            throw new ProcessingException("Транзакция #{$transactionId} не найдена");
        }

        // Проверяем, не обработана ли уже
        $status = TransactionStatus::from($transaction->status);
        if ($status->isFinal()) {
            Log::channel('transactions')->warning('Попытка обработать завершённую транзакцию', [
                'transaction_id' => $transactionId,
                'status' => $transaction->status,
            ]);

            return ProcessingResultDTO::failure(
                'ALREADY_PROCESSED',
                'Транзакция уже обработана'
            );
        }

        // Устанавливаем статус "в обработке"
        $this->repository->updateStatus($transactionId, TransactionStatus::PROCESSING->value);

        try {
            $result = $this->executeProcessing($transaction);
            $this->handleResult($transaction, $result);

            return $result;
        } catch (Throwable $e) {
            return $this->handleError($transaction, $e);
        }
    }

    /**
     * Выполнить обработку через подходящий процессор
     */
    private function executeProcessing(Transaction $transaction): ProcessingResultDTO
    {
        $dto = $transaction->toDTO();
        $processor = $this->findProcessor($transaction->type);

        if ($processor === null) {
            throw new ProcessingException(
                "Не найден процессор для типа транзакции: {$transaction->type}"
            );
        }

        // Валидация процессором
        if (!$processor->validate($dto)) {
            return ProcessingResultDTO::failure(
                'VALIDATION_FAILED',
                'Транзакция не прошла валидацию процессора'
            );
        }

        return $processor->process($dto);
    }

    /**
     * Найти подходящий процессор
     */
    private function findProcessor(string $type): ?TransactionProcessorInterface
    {
        return $this->processors
            ->first(fn (TransactionProcessorInterface $p) => $p->supports($type));
    }

    /**
     * Обработать результат
     */
    private function handleResult(Transaction $transaction, ProcessingResultDTO $result): void
    {
        if ($result->success) {
            if ($result->txHash !== null) {
                $this->repository->setTxHash($transaction->id, $result->txHash);
            }

            $this->repository->updateStatus($transaction->id, $result->status);

            if ($result->status === TransactionStatus::COMPLETED->value) {
                event(new TransactionCompleted($transaction->fresh()));
            }

            Log::channel('transactions')->info('Транзакция обработана успешно', [
                'transaction_id' => $transaction->id,
                'status' => $result->status,
                'tx_hash' => $result->txHash,
            ]);
        } else {
            $this->repository->updateStatus(
                $transaction->id,
                TransactionStatus::FAILED->value,
                $result->message
            );

            event(new TransactionFailed($transaction->fresh(), $result->message));

            Log::channel('transactions')->error('Ошибка обработки транзакции', [
                'transaction_id' => $transaction->id,
                'error_code' => $result->errorCode,
                'message' => $result->message,
            ]);
        }
    }

    /**
     * Обработать исключение
     */
    private function handleError(Transaction $transaction, Throwable $e): ProcessingResultDTO
    {
        $result = ProcessingResultDTO::failure(
            'PROCESSING_ERROR',
            $e->getMessage(),
            ['exception' => get_class($e)]
        );

        // Если можно повторить - оставляем в pending
        if ($result->shouldRetry()) {
            $this->repository->updateStatus(
                $transaction->id,
                TransactionStatus::PENDING->value,
                $e->getMessage()
            );

            Log::channel('transactions')->warning('Транзакция будет повторена', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);
        } else {
            $this->repository->updateStatus(
                $transaction->id,
                TransactionStatus::FAILED->value,
                $e->getMessage()
            );

            event(new TransactionFailed($transaction->fresh(), $e->getMessage()));
        }

        Log::channel('transactions')->error('Исключение при обработке транзакции', [
            'transaction_id' => $transaction->id,
            'exception' => get_class($e),
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);

        return $result;
    }

    /**
     * Обработать пакет pending транзакций
     */
    public function processPendingBatch(int $limit = 100): array
    {
        $transactions = $this->repository->getPendingTransactions($limit);
        $results = [];

        foreach ($transactions as $transaction) {
            $results[$transaction->id] = $this->process($transaction->id);
        }

        return $results;
    }
}

