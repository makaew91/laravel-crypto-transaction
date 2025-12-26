<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\DTO;

/**
 * Enum TransactionStatus
 * 
 * Типобезопасное перечисление статусов транзакции.
 * Использование enum вместо констант для лучшей типизации.
 */
enum TransactionStatus: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case CONFIRMING = 'confirming';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';
    case EXPIRED = 'expired';

    /**
     * Проверить, является ли статус финальным
     */
    public function isFinal(): bool
    {
        return in_array($this, [
            self::COMPLETED,
            self::FAILED,
            self::CANCELLED,
            self::EXPIRED,
        ], true);
    }

    /**
     * Проверить, можно ли отменить транзакцию с этим статусом
     */
    public function isCancellable(): bool
    {
        return $this === self::PENDING;
    }

    /**
     * Проверить, требует ли статус обработки
     */
    public function requiresProcessing(): bool
    {
        return in_array($this, [
            self::PENDING,
            self::PROCESSING,
            self::CONFIRMING,
        ], true);
    }

    /**
     * Получить человекочитаемое описание статуса
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::PENDING => 'Ожидает обработки',
            self::PROCESSING => 'В обработке',
            self::CONFIRMING => 'Подтверждение',
            self::COMPLETED => 'Завершена',
            self::FAILED => 'Ошибка',
            self::CANCELLED => 'Отменена',
            self::EXPIRED => 'Истекла',
        };
    }

    /**
     * Получить CSS-класс для UI
     */
    public function getCssClass(): string
    {
        return match ($this) {
            self::PENDING => 'badge-warning',
            self::PROCESSING => 'badge-info',
            self::CONFIRMING => 'badge-primary',
            self::COMPLETED => 'badge-success',
            self::FAILED, self::CANCELLED, self::EXPIRED => 'badge-danger',
        };
    }
}