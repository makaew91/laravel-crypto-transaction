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
 * Class TransactionStatusChanged
 * 
 * Событие изменения статуса транзакции.
 */
class TransactionStatusChanged implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly Transaction $transaction,
        public readonly string $oldStatus,
        public readonly string $newStatus,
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
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
            'tx_hash' => $this->transaction->tx_hash,
            'confirmations' => $this->transaction->confirmations,
            'updated_at' => $this->transaction->updated_at->toIso8601String(),
        ];
    }

    public function broadcastAs(): string
    {
        return 'transaction.status_changed';
    }
}

