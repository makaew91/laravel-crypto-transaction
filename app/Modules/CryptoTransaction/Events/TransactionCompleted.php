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
 * Class TransactionCompleted
 * 
 * Событие успешного завершения транзакции.
 */
class TransactionCompleted implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly Transaction $transaction,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->transaction->user_id}.transactions"),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->transaction->id,
            'type' => $this->transaction->type,
            'amount' => $this->transaction->amount,
            'currency' => $this->transaction->currency,
            'tx_hash' => $this->transaction->tx_hash,
            'fee' => $this->transaction->fee,
            'processed_at' => $this->transaction->processed_at?->toIso8601String(),
        ];
    }

    public function broadcastAs(): string
    {
        return 'transaction.completed';
    }
}

