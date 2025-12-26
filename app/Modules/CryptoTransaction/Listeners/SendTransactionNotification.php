<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Listeners;

use App\Modules\CryptoTransaction\Events\TransactionCompleted;
use App\Modules\CryptoTransaction\Notifications\TransactionCompletedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Class SendTransactionNotification
 * 
 * Listener для отправки уведомления о завершённой транзакции.
 * Выполняется асинхронно через очередь.
 */
class SendTransactionNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Очередь для обработки
     */
    public string $queue = 'notifications';

    /**
     * Задержка перед обработкой (секунды)
     */
    public int $delay = 5;

    public function handle(TransactionCompleted $event): void
    {
        $transaction = $event->transaction;
        $user = $transaction->user;

        if ($user === null) {
            Log::channel('transactions')->warning('Пользователь не найден для уведомления', [
                'transaction_id' => $transaction->id,
            ]);
            return;
        }

        // Отправляем уведомление пользователю
        $user->notify(new TransactionCompletedNotification($transaction));

        Log::channel('transactions')->info('Уведомление о транзакции отправлено', [
            'transaction_id' => $transaction->id,
            'user_id' => $user->id,
        ]);
    }

    /**
     * Определить, следует ли обрабатывать событие
     */
    public function shouldQueue(TransactionCompleted $event): bool
    {
        // Отправляем уведомления только для значимых сумм
        return bccomp($event->transaction->amount, '0.01', 8) > 0;
    }
}

