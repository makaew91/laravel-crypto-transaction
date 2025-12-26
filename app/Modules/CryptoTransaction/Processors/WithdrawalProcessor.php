<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Processors;

use App\Modules\CryptoTransaction\Contracts\TransactionProcessorInterface;
use App\Modules\CryptoTransaction\DTO\BlockchainTransactionDTO;
use App\Modules\CryptoTransaction\DTO\ProcessingResultDTO;
use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\Jobs\CheckTransactionConfirmationsJob;
use App\Modules\CryptoTransaction\Services\BlockchainGatewayFactory;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Class WithdrawalProcessor
 * 
 * Процессор для обработки выводов криптовалюты.
 * Реализует Strategy Pattern для типа "withdrawal".
 */
class WithdrawalProcessor implements TransactionProcessorInterface
{
    private const TRANSACTION_TYPE = 'withdrawal';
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
        // Проверяем наличие обязательных полей
        if (empty($transaction->fromAddress)) {
            return false;
        }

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
        try {
            $gateway = $this->gatewayFactory->make($transaction->network);

            // Формируем транзакцию для блокчейна
            $blockchainTx = new BlockchainTransactionDTO(
                fromAddress: $transaction->fromAddress,
                toAddress: $transaction->toAddress,
                amount: $transaction->amount,
                privateKey: null, // В реальности получаем из HSM
                memo: $transaction->memo,
            );

            // Отправляем транзакцию
            $txHash = $gateway->sendTransaction($blockchainTx);

            Log::channel('transactions')->info('Withdrawal отправлен в блокчейн', [
                'transaction_id' => $transaction->id,
                'tx_hash' => $txHash,
                'network' => $transaction->network,
            ]);

            // Запускаем job для отслеживания подтверждений
            CheckTransactionConfirmationsJob::dispatch(
                $transaction->id,
                $txHash,
                $transaction->network
            )->delay(now()->addSeconds(30))->onQueue('confirmations');

            return ProcessingResultDTO::processing(
                txHash: $txHash,
                message: 'Транзакция отправлена, ожидание подтверждений',
                metadata: ['network' => $transaction->network]
            );
        } catch (Throwable $e) {
            Log::channel('transactions')->error('Ошибка обработки withdrawal', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);

            return ProcessingResultDTO::failure(
                errorCode: 'WITHDRAWAL_FAILED',
                message: $e->getMessage()
            );
        }
    }

    public function getPriority(): int
    {
        return self::PRIORITY;
    }
}

