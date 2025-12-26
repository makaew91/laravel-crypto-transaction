<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Models;

use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

/**
 * Class Transaction
 * 
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $currency
 * @property string $network
 * @property string $amount
 * @property string $from_address
 * @property string $to_address
 * @property string $status
 * @property string|null $tx_hash
 * @property string|null $memo
 * @property int|null $confirmations
 * @property string|null $fee
 * @property string|null $error_message
 * @property \Carbon\Carbon|null $processed_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Transaction extends Model
{
    use HasFactory;

    protected $table = 'crypto_transactions';

    protected $fillable = [
        'user_id',
        'type',
        'currency',
        'network',
        'amount',
        'from_address',
        'to_address',
        'status',
        'tx_hash',
        'memo',
        'confirmations',
        'fee',
        'error_message',
        'processed_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'confirmations' => 'integer',
        'processed_at' => 'datetime',
    ];

    /**
     * Связь с пользователем
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Scope: только pending транзакции
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', TransactionStatus::PENDING->value);
    }

    /**
     * Scope: транзакции требующие обработки
     */
    public function scopeRequiresProcessing(Builder $query): Builder
    {
        return $query->whereIn('status', [
            TransactionStatus::PENDING->value,
            TransactionStatus::PROCESSING->value,
            TransactionStatus::CONFIRMING->value,
        ]);
    }

    /**
     * Scope: по типу транзакции
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope: по сети
     */
    public function scopeOfNetwork(Builder $query, string $network): Builder
    {
        return $query->where('network', $network);
    }

    /**
     * Конвертировать модель в DTO
     */
    public function toDTO(): TransactionDTO
    {
        return TransactionDTO::fromArray($this->toArray());
    }

    /**
     * Получить объект статуса
     */
    public function getStatusEnum(): TransactionStatus
    {
        return TransactionStatus::from($this->status);
    }

    /**
     * Проверить, можно ли отменить транзакцию
     */
    public function isCancellable(): bool
    {
        return $this->getStatusEnum()->isCancellable();
    }

    /**
     * Проверить, завершена ли транзакция
     */
    public function isCompleted(): bool
    {
        return $this->status === TransactionStatus::COMPLETED->value;
    }

    /**
     * Проверить, провалена ли транзакция
     */
    public function isFailed(): bool
    {
        return $this->status === TransactionStatus::FAILED->value;
    }
}