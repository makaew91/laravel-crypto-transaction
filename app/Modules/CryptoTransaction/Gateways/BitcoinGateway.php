<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Gateways;

use App\Modules\CryptoTransaction\Contracts\BlockchainGatewayInterface;
use App\Modules\CryptoTransaction\DTO\BlockchainTransactionDTO;
use App\Modules\CryptoTransaction\DTO\WalletBalanceDTO;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Class BitcoinGateway
 * 
 * Gateway для работы с Bitcoin блокчейном.
 * Демонстрационная реализация.
 */
class BitcoinGateway implements BlockchainGatewayInterface
{
    private const NETWORK_NAME = 'Bitcoin';
    private const CURRENCY_SYMBOL = 'BTC';

    // Bitcoin address patterns
    private const LEGACY_REGEX = '/^[13][a-km-zA-HJ-NP-Z1-9]{25,34}$/';
    private const SEGWIT_REGEX = '/^bc1[ac-hj-np-z02-9]{11,71}$/i';

    public function __construct(
        private readonly string $apiUrl,
        private readonly string $apiKey,
    ) {}

    public function sendTransaction(BlockchainTransactionDTO $transaction): string
    {
        Log::channel('blockchain')->info('Отправка Bitcoin транзакции', [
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
            $response = Http::get("{$this->apiUrl}/tx/{$hash}");

            if ($response->failed()) {
                return 'pending';
            }

            $data = $response->json();

            return isset($data['block_height']) ? 'confirmed' : 'pending';
        } catch (\Throwable $e) {
            Log::channel('blockchain')->error('Ошибка получения статуса Bitcoin транзакции', [
                'hash' => $hash,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function getConfirmations(string $hash): int
    {
        try {
            $response = Http::get("{$this->apiUrl}/tx/{$hash}");

            if ($response->failed()) {
                return 0;
            }

            return $response->json('confirmations', 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getBalance(string $address): WalletBalanceDTO
    {
        try {
            $response = Http::get("{$this->apiUrl}/address/{$address}");
            $data = $response->json();

            // Конвертируем satoshi в BTC
            $balanceSatoshi = $data['chain_stats']['funded_txo_sum'] 
                            - $data['chain_stats']['spent_txo_sum'];
            $balanceBtc = bcdiv((string) $balanceSatoshi, '100000000', 8);

            return new WalletBalanceDTO(
                address: $address,
                balance: $balanceBtc,
                currency: self::CURRENCY_SYMBOL,
                network: strtolower(self::NETWORK_NAME),
                updatedAt: new \DateTimeImmutable(),
            );
        } catch (\Throwable $e) {
            Log::channel('blockchain')->error('Ошибка получения баланса Bitcoin', [
                'address' => $address,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function validateAddress(string $address): bool
    {
        // Legacy адреса (P2PKH, P2SH)
        if (preg_match(self::LEGACY_REGEX, $address)) {
            return true;
        }

        // SegWit адреса (Bech32)
        if (preg_match(self::SEGWIT_REGEX, $address)) {
            return true;
        }

        return false;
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

