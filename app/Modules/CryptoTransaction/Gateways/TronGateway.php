<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Gateways;

use App\Modules\CryptoTransaction\Contracts\BlockchainGatewayInterface;
use App\Modules\CryptoTransaction\DTO\BlockchainTransactionDTO;
use App\Modules\CryptoTransaction\DTO\WalletBalanceDTO;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Class TronGateway
 * 
 * Gateway для работы с TRON блокчейном.
 */
class TronGateway implements BlockchainGatewayInterface
{
    private const NETWORK_NAME = 'Tron';
    private const CURRENCY_SYMBOL = 'TRX';
    private const ADDRESS_REGEX = '/^T[a-zA-HJ-NP-Z0-9]{33}$/';

    public function __construct(
        private readonly string $apiUrl,
        private readonly string $apiKey,
    ) {}

    public function sendTransaction(BlockchainTransactionDTO $transaction): string
    {
        Log::channel('blockchain')->info('Отправка TRON транзакции', [
            'from' => $transaction->fromAddress,
            'to' => $transaction->toAddress,
            'amount' => $transaction->amount,
        ]);

        // Mock для демонстрации
        return bin2hex(random_bytes(32));
    }

    public function getTransactionStatus(string $hash): string
    {
        try {
            $response = Http::withHeaders([
                'TRON-PRO-API-KEY' => $this->apiKey,
            ])->get("{$this->apiUrl}/wallet/gettransactionbyid", [
                'value' => $hash,
            ]);

            $data = $response->json();

            if (empty($data)) {
                return 'pending';
            }

            return isset($data['ret'][0]['contractRet']) 
                && $data['ret'][0]['contractRet'] === 'SUCCESS'
                    ? 'confirmed'
                    : 'failed';
        } catch (\Throwable $e) {
            Log::channel('blockchain')->error('Ошибка получения статуса TRON транзакции', [
                'hash' => $hash,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function getConfirmations(string $hash): int
    {
        try {
            $txResponse = Http::withHeaders([
                'TRON-PRO-API-KEY' => $this->apiKey,
            ])->get("{$this->apiUrl}/wallet/gettransactioninfobyid", [
                'value' => $hash,
            ]);

            $txData = $txResponse->json();

            if (empty($txData) || !isset($txData['blockNumber'])) {
                return 0;
            }

            $blockResponse = Http::withHeaders([
                'TRON-PRO-API-KEY' => $this->apiKey,
            ])->get("{$this->apiUrl}/wallet/getnowblock");

            $currentBlock = $blockResponse->json('block_header.raw_data.number', 0);

            return max(0, $currentBlock - $txData['blockNumber'] + 1);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getBalance(string $address): WalletBalanceDTO
    {
        try {
            $response = Http::withHeaders([
                'TRON-PRO-API-KEY' => $this->apiKey,
            ])->post("{$this->apiUrl}/wallet/getaccount", [
                'address' => $address,
                'visible' => true,
            ]);

            $data = $response->json();

            // TRX баланс в SUN, конвертируем в TRX
            $balanceSun = $data['balance'] ?? 0;
            $balanceTrx = bcdiv((string) $balanceSun, '1000000', 6);

            return new WalletBalanceDTO(
                address: $address,
                balance: $balanceTrx,
                currency: self::CURRENCY_SYMBOL,
                network: strtolower(self::NETWORK_NAME),
                updatedAt: new \DateTimeImmutable(),
            );
        } catch (\Throwable $e) {
            Log::channel('blockchain')->error('Ошибка получения баланса TRON', [
                'address' => $address,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function validateAddress(string $address): bool
    {
        return (bool) preg_match(self::ADDRESS_REGEX, $address);
    }

    public function getNetworkName(): string
    {
        return self::NETWORK_NAME;
    }

    public function getCurrencySymbol(): string
    {
        return self::CURRENCY_SYMBOL;
    }
}

