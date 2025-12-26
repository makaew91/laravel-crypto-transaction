<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Notifications;

use App\Modules\CryptoTransaction\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Class TransactionCompletedNotification
 * 
 * Уведомление о завершении транзакции.
 * Поддерживает multiple каналы доставки.
 */
class TransactionCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Transaction $transaction,
    ) {}

    /**
     * Каналы доставки уведомления
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Email представление
     */
    public function toMail(object $notifiable): MailMessage
    {
        $typeLabels = [
            'deposit' => 'Депозит',
            'withdrawal' => 'Вывод',
            'transfer' => 'Перевод',
        ];

        $type = $typeLabels[$this->transaction->type] ?? $this->transaction->type;

        return (new MailMessage())
            ->subject("✅ {$type} успешно завершён")
            ->greeting("Здравствуйте, {$notifiable->name}!")
            ->line("{$type} на сумму {$this->transaction->amount} {$this->transaction->currency} успешно завершён.")
            ->line("ID транзакции: #{$this->transaction->id}")
            ->when(
                $this->transaction->tx_hash,
                fn ($message) => $message->line("Хеш транзакции: {$this->transaction->tx_hash}")
            )
            ->action('Посмотреть детали', url("/transactions/{$this->transaction->id}"))
            ->line('Спасибо за использование нашего сервиса!');
    }

    /**
     * Database представление
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'transaction_completed',
            'transaction_id' => $this->transaction->id,
            'transaction_type' => $this->transaction->type,
            'amount' => $this->transaction->amount,
            'currency' => $this->transaction->currency,
            'tx_hash' => $this->transaction->tx_hash,
        ];
    }

    /**
     * Broadcast представление (для real-time)
     */
    public function toBroadcast(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}

