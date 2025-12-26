<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\DTO;

/**
 * Class ProcessingResultDTO
 * 
 * Результат обработки транзакции.
 * Immutable объект с named constructors для ясности кода.
 */
final readonly class ProcessingResultDTO
{
    private function __construct(
        public bool $success,
        public string $status,
        public ?string $txHash,
        public ?string $message,
        public ?string $errorCode,
        public array $metadata,
    ) {}

    /**
     * Создать успешный результат
     */
    public static function success(
        string $txHash,
        string $status = 'completed',
        ?string $message = null,
        array $metadata = []
    ): self {
        return new self(
            success: true,
            status: $status,
            txHash: $txHash,
            message: $message ?? 'Транзакция успешно обработана',
            errorCode: null,
            metadata: $metadata,
        );
    }

    /**
     * Создать результат "в обработке"
     */
    public static function processing(
        string $txHash,
        ?string $message = null,
        array $metadata = []
    ): self {
        return new self(
            success: true,
            status: TransactionStatus::PROCESSING->value,
            txHash: $txHash,
            message: $message ?? 'Транзакция отправлена на обработку',
            errorCode: null,
            metadata: $metadata,
        );
    }

    /**
     * Создать результат "ожидает подтверждений"
     */
    public static function confirming(
        string $txHash,
        int $confirmations,
        int $requiredConfirmations,
        array $metadata = []
    ): self {
        return new self(
            success: true,
            status: TransactionStatus::CONFIRMING->value,
            txHash: $txHash,
            message: sprintf(
                'Ожидание подтверждений: %d/%d',
                $confirmations,
                $requiredConfirmations
            ),
            errorCode: null,
            metadata: array_merge($metadata, [
                'confirmations' => $confirmations,
                'required_confirmations' => $requiredConfirmations,
            ]),
        );
    }

    /**
     * Создать результат с ошибкой
     */
    public static function failure(
        string $errorCode,
        string $message,
        array $metadata = []
    ): self {
        return new self(
            success: false,
            status: TransactionStatus::FAILED->value,
            txHash: null,
            message: $message,
            errorCode: $errorCode,
            metadata: $metadata,
        );
    }

    /**
     * Проверить, требуется ли повторная попытка
     */
    public function shouldRetry(): bool
    {
        if ($this->success) {
            return false;
        }

        $nonRetryableErrors = [
            'INSUFFICIENT_BALANCE',
            'INVALID_ADDRESS',
            'TRANSACTION_REJECTED',
            'DUPLICATE_TRANSACTION',
        ];

        return !in_array($this->errorCode, $nonRetryableErrors, true);
    }
}

