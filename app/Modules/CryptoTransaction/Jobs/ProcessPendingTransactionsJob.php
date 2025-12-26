<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Jobs;

use App\Modules\CryptoTransaction\Services\TransactionProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Class ProcessPendingTransactionsJob
 * 
 * Периодический job для обработки pending транзакций.
 * Запускается через Scheduler для гарантированной обработки.
 */
class ProcessPendingTransactionsJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 300;
    public int $uniqueFor = 60;

    public function __construct(
        public readonly int $batchSize = 100,
    ) {}

    public function uniqueId(): string
    {
        return 'process_pending_transactions';
    }

    public function handle(TransactionProcessingService $processingService): void
    {
        Log::channel('transactions')->info('Запуск пакетной обработки pending транзакций', [
            'batch_size' => $this->batchSize,
        ]);

        $results = $processingService->processPendingBatch($this->batchSize);

        $stats = $this->calculateStats($results);

        Log::channel('transactions')->info('Пакетная обработка завершена', $stats);
    }

    /**
     * Подсчитать статистику обработки
     */
    private function calculateStats(array $results): array
    {
        $total = count($results);
        $successful = 0;
        $failed = 0;

        foreach ($results as $result) {
            if ($result->success) {
                $successful++;
            } else {
                $failed++;
            }
        }

        return [
            'total' => $total,
            'successful' => $successful,
            'failed' => $failed,
            'success_rate' => $total > 0 ? round(($successful / $total) * 100, 2) : 0,
        ];
    }

    public function tags(): array
    {
        return ['batch-processing', 'pending-transactions'];
    }
}

