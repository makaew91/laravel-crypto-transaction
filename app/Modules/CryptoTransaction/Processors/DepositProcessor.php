<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Processors;

use App\Modules\CryptoTransaction\Contracts\TransactionProcessorInterface;
use App\Modules\CryptoTransaction\DTO\ProcessingResultDTO;
use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\Jobs\CheckTransactionConfirmationsJob;
use App\Modules\CryptoTransaction\Services\BlockchainGatewayFactory;
use Illuminate\Support\Facades\Log;

/**
 * Class DepositProcessor
 * 
 * Процессор для обработки депозитов криптовалюты.
 * Депозиты приходят извне, поэтому только проверяем статус.
 */
class DepositProcessor implements TransactionProcessorInterface
{
    private const TRANSACTION_TYPE = 'deposit';
    private const PRIORITY = 100;

    public function __construct(
        private readonly BlockchainGatewayFactory $gatewayFactory,
    ) {}

    public function supports(string $transactionType): bool
    {
        return $transactionType === self::TRANSACTION_TYPE;
    }

    public function validate(TransactionDTO $transaction): bool
    {
        // Для депозита нужен хеш транзакции и адрес получателя
        if (empty($transaction->toAddress)) {
            return false;
        }

        if (bccomp($transaction->amount, '0', 18) <= 0) {
            return false;
        }

        return true;
    }

    public function process(TransactionDTO $transaction): ProcessingResultDTO
    {
        // Если есть хеш - проверяем подтверждения
        if ($transaction->txHash !== null) {
            return $this->checkExistingTransaction($transaction);
        }

        // Если хеша нет - депозит ждёт входящую транзакцию
        Log::channel('transactions')->info('Deposit ожидает входящую транзакцию', [
            'transaction_id' => $transaction->id,
            'to_address' => $transaction->toAddress,
        ]);

        return ProcessingResultDTO::processing(
            txHash: '',
            message: 'Ожидание входящей транзакции',
            metadata: ['awaiting_deposit' => true]
        );
    }

    /**
     * Проверить существующую транзакцию в блокчейне
     */
    private function checkExistingTransaction(TransactionDTO $transaction): ProcessingResultDTO
    {
        try {
            $gateway = $this->gatewayFactory->make($transaction->network);
            $confirmations = $gateway->getConfirmations($transaction->txHash);

            $requiredConfirmations = $this->getRequiredConfirmations($transaction->network);

            if ($confirmations >= $requiredConfirmations) {
                return ProcessingResultDTO::success(
                    txHash: $transaction->txHash,
                    message: 'Депозит подтверждён',
                    metadata: ['confirmations' => $confirmations]
                );
            }

            // Запускаем отслеживание подтверждений
            CheckTransactionConfirmationsJob::dispatch(
                $transaction->id,
                $transaction->txHash,
                $transaction->network
            )->delay(now()->addSeconds(15))->onQueue('confirmations');

            return ProcessingResultDTO::confirming(
                txHash: $transaction->txHash,
                confirmations: $confirmations,
                requiredConfirmations: $requiredConfirmations
            );
        } catch (\Throwable $e) {
            Log::channel('transactions')->error('Ошибка проверки deposit', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);

            return ProcessingResultDTO::failure(
                errorCode: 'DEPOSIT_CHECK_FAILED',
                message: $e->getMessage()
            );
        }
    }

    private function getRequiredConfirmations(string $network): int
    {
        return match (strtolower($network)) {
            'bitcoin' => 3,
            'ethereum' => 12,
            'bsc' => 15,
            'polygon' => 128,
            'tron' => 19,
            default => 12,
        };
    }

    public function getPriority(): int
    {
        return self::PRIORITY;
    }
}

