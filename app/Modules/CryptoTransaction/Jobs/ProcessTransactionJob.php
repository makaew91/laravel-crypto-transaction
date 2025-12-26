<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Jobs;

use App\Modules\CryptoTransaction\Services\TransactionProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Class ProcessTransactionJob
 * 
 * Job для асинхронной обработки транзакций.
 *
 */
class ProcessTransactionJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Количество попыток выполнения job
     */
    public int $tries = 3;

    /**
     * Таймаут выполнения (секунды)
     */
    public int $timeout = 120;

    /**
     * Время уникальности (секунды)
     */
    public int $uniqueFor = 300;

    /**
     * Backoff между попытками (секунды)
     */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $transactionId,
    ) {}

    /**
     * Уникальный ID для предотвращения дубликатов
     */
    public function uniqueId(): string
    {
        return "transaction_{$this->transactionId}";
    }

    /**
     * Middleware для предотвращения параллельной обработки
     * одной и той же транзакции
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping($this->transactionId))
                ->releaseAfter(60)
                ->expireAfter(180),
        ];
    }

    /**
     * Выполнение job
     */
    public function handle(TransactionProcessingService $processingService): void
    {
        Log::channel('transactions')->info('Начало обработки транзакции в очереди', [
            'transaction_id' => $this->transactionId,
            'attempt' => $this->attempts(),
        ]);

        $result = $processingService->process($this->transactionId);

        Log::channel('transactions')->info('Транзакция обработана в очереди', [
            'transaction_id' => $this->transactionId,
            'success' => $result->success,
            'status' => $result->status,
        ]);
    }

    /**
     * Обработка неудачного выполнения
     */
    public function failed(Throwable $exception): void
    {
        Log::channel('transactions')->error('Job обработки транзакции провалился', [
            'transaction_id' => $this->transactionId,
            'exception' => get_class($exception),
            'message' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }

    /**
     * Определить, следует ли повторить попытку
     */
    public function retryUntil(): \DateTime
    {
        return now()->addHours(1);
    }

    /**
     * Теги для мониторинга в Horizon
     */
    public function tags(): array
    {
        return [
            'transaction',
            "transaction:{$this->transactionId}",
        ];
    }
}