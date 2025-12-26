<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Events;

use App\Modules\CryptoTransaction\Models\Transaction;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Class TransactionCreated
 * 
 * Событие создания новой транзакции.
 */
class TransactionCreated implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly Transaction $transaction,
    ) {}

    /**
     * Каналы для broadcast
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->transaction->user_id}.transactions"),
        ];
    }

    /**
     * Данные для broadcast
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->transaction->id,
            'type' => $this->transaction->type,
            'amount' => $this->transaction->amount,
            'currency' => $this->transaction->currency,
            'status' => $this->transaction->status,
            'created_at' => $this->transaction->created_at->toIso8601String(),
        ];
    }

    /**
     * Имя события для broadcast
     */
    public function broadcastAs(): string
    {
        return 'transaction.created';
    }
}

