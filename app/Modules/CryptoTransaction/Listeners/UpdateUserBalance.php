<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Listeners;

use App\Modules\CryptoTransaction\Events\TransactionCompleted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Class UpdateUserBalance
 * 
 * Listener для обновления баланса пользователя после транзакции.
 * Критичная операция - выполняется с высоким приоритетом.
 */
class UpdateUserBalance implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'high';
    public int $tries = 5;

    public function handle(TransactionCompleted $event): void
    {
        $transaction = $event->transaction;

        DB::transaction(function () use ($transaction) {
            // Здесь логика обновления баланса пользователя
            // В реальном приложении это работа с таблицей balances
            
            $operation = match ($transaction->type) {
                'deposit' => 'add',
                'withdrawal' => 'subtract',
                default => null,
            };

            if ($operation === null) {
                return;
            }

            // Пример: обновление баланса
            // $this->balanceService->updateBalance(
            //     userId: $transaction->user_id,
            //     currency: $transaction->currency,
            //     amount: $transaction->amount,
            //     operation: $operation,
            // );

            Log::channel('transactions')->info('Баланс пользователя обновлён', [
                'transaction_id' => $transaction->id,
                'user_id' => $transaction->user_id,
                'operation' => $operation,
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
            ]);
        });
    }

    /**
     * Обработка неудачного выполнения
     */
    public function failed(TransactionCompleted $event, \Throwable $exception): void
    {
        Log::channel('transactions')->critical('Не удалось обновить баланс пользователя', [
            'transaction_id' => $event->transaction->id,
            'user_id' => $event->transaction->user_id,
            'error' => $exception->getMessage(),
        ]);

        // Здесь можно отправить alert команде
    }
}

