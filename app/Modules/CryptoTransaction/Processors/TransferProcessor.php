<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Processors;

use App\Modules\CryptoTransaction\Contracts\TransactionProcessorInterface;
use App\Modules\CryptoTransaction\DTO\ProcessingResultDTO;
use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use Illuminate\Support\Facades\Log;

/**
 * Class TransferProcessor
 * 
 * Процессор для внутренних переводов между пользователями.
 * Не требует работы с блокчейном - только обновление балансов.
 */
class TransferProcessor implements TransactionProcessorInterface
{
    private const TRANSACTION_TYPE = 'transfer';
    private const PRIORITY = 90;

    public function supports(string $transactionType): bool
    {
        return $transactionType === self::TRANSACTION_TYPE;
    }

    public function validate(TransactionDTO $transaction): bool
    {
        if (empty($transaction->fromAddress) || empty($transaction->toAddress)) {
            return false;
        }

        if ($transaction->fromAddress === $transaction->toAddress) {
            return false;
        }

        if (bccomp($transaction->amount, '0', 18) <= 0) {
            return false;
        }

        return true;
    }

    public function process(TransactionDTO $transaction): ProcessingResultDTO
    {
        try {
            // Внутренние переводы обрабатываются мгновенно
            // Генерируем внутренний ID транзакции
            $internalTxId = 'internal_' . uniqid('', true);

            Log::channel('transactions')->info('Внутренний перевод выполнен', [
                'transaction_id' => $transaction->id,
                'internal_tx_id' => $internalTxId,
                'from' => $transaction->fromAddress,
                'to' => $transaction->toAddress,
                'amount' => $transaction->amount,
            ]);

            return ProcessingResultDTO::success(
                txHash: $internalTxId,
                message: 'Внутренний перевод выполнен успешно',
                metadata: [
                    'type' => 'internal',
                    'instant' => true,
                ]
            );
        } catch (\Throwable $e) {
            Log::channel('transactions')->error('Ошибка внутреннего перевода', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);

            return ProcessingResultDTO::failure(
                errorCode: 'TRANSFER_FAILED',
                message: $e->getMessage()
            );
        }
    }

    public function getPriority(): int
    {
        return self::PRIORITY;
    }
}

