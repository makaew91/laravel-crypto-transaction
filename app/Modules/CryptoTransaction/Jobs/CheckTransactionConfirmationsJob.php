<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Jobs;

use App\Modules\CryptoTransaction\Contracts\TransactionRepositoryInterface;
use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use App\Modules\CryptoTransaction\Events\TransactionCompleted;
use App\Modules\CryptoTransaction\Services\BlockchainGatewayFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Class CheckTransactionConfirmationsJob
 * 
 * Job для проверки подтверждений транзакции в блокчейне.
 * Переопрашивает блокчейн до достижения нужного количества подтверждений.
 */
class CheckTransactionConfirmationsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Необходимое количество подтверждений по сетям
     */
    private const REQUIRED_CONFIRMATIONS = [
        'bitcoin' => 3,
        'ethereum' => 12,
        'bsc' => 15,
        'polygon' => 128,
        'tron' => 19,
    ];

    public int $tries = 50;
    public int $timeout = 60;

    public function __construct(
        public readonly int $transactionId,
        public readonly string $txHash,
        public readonly string $network,
    ) {}

    public function handle(
        TransactionRepositoryInterface $repository,
        BlockchainGatewayFactory $gatewayFactory,
    ): void {
        $transaction = $repository->findById($this->transactionId);

        if ($transaction === null) {
            Log::channel('transactions')->warning('Транзакция не найдена для проверки подтверждений', [
                'transaction_id' => $this->transactionId,
            ]);
            return;
        }

        $status = TransactionStatus::from($transaction->status);
        if ($status->isFinal()) {
            return;
        }

        try {
            $gateway = $gatewayFactory->make($this->network);
            $confirmations = $gateway->getConfirmations($this->txHash);
            $required = $this->getRequiredConfirmations();

            // Обновляем количество подтверждений
            $repository->updateConfirmations($this->transactionId, $confirmations);

            Log::channel('transactions')->info('Проверка подтверждений', [
                'transaction_id' => $this->transactionId,
                'confirmations' => $confirmations,
                'required' => $required,
            ]);

            if ($confirmations >= $required) {
                // Достаточно подтверждений - завершаем
                $repository->updateStatus(
                    $this->transactionId,
                    TransactionStatus::COMPLETED->value
                );

                event(new TransactionCompleted($transaction->fresh()));

                Log::channel('transactions')->info('Транзакция подтверждена', [
                    'transaction_id' => $this->transactionId,
                    'confirmations' => $confirmations,
                ]);
            } else {
                // Недостаточно подтверждений - повторяем через delay
                $this->release($this->calculateDelay($confirmations, $required));
            }
        } catch (Throwable $e) {
            Log::channel('transactions')->error('Ошибка проверки подтверждений', [
                'transaction_id' => $this->transactionId,
                'error' => $e->getMessage(),
            ]);

            $this->release(60);
        }
    }

    /**
     * Получить необходимое количество подтверждений для сети
     */
    private function getRequiredConfirmations(): int
    {
        return self::REQUIRED_CONFIRMATIONS[strtolower($this->network)] ?? 12;
    }

    /**
     * Рассчитать задержку перед следующей проверкой
     * Чем ближе к нужному количеству, тем чаще проверяем
     */
    private function calculateDelay(int $current, int $required): int
    {
        $remaining = $required - $current;
        $percentage = $current / $required;

        return match (true) {
            $percentage >= 0.8 => 15,   // 80%+ - каждые 15 сек
            $percentage >= 0.5 => 30,   // 50%+ - каждые 30 сек
            $percentage >= 0.2 => 60,   // 20%+ - каждую минуту
            default => 120,              // Иначе - каждые 2 мин
        };
    }

    public function failed(Throwable $exception): void
    {
        Log::channel('transactions')->error('Job проверки подтверждений провалился', [
            'transaction_id' => $this->transactionId,
            'tx_hash' => $this->txHash,
            'exception' => $exception->getMessage(),
        ]);
    }

    public function tags(): array
    {
        return [
            'confirmations',
            "transaction:{$this->transactionId}",
            "network:{$this->network}",
        ];
    }
}