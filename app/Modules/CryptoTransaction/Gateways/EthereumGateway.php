<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Gateways;

use App\Modules\CryptoTransaction\Contracts\BlockchainGatewayInterface;
use App\Modules\CryptoTransaction\DTO\BlockchainTransactionDTO;
use App\Modules\CryptoTransaction\DTO\WalletBalanceDTO;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Class EthereumGateway
 * 
 * Gateway для работы с Ethereum блокчейном.
 * Реализация BlockchainGatewayInterface для сети Ethereum.
 * 
 * ПРИМЕЧАНИЕ: Это демонстрационная реализация.
 * В продакшене используется web3.php или аналогичная библиотека.
 */
class EthereumGateway implements BlockchainGatewayInterface
{
    private const NETWORK_NAME = 'Ethereum';
    private const CURRENCY_SYMBOL = 'ETH';
    private const ADDRESS_REGEX = '/^0x[a-fA-F0-9]{40}$/';

    public function __construct(
        private readonly string $rpcUrl,
        private readonly string $apiKey,
    ) {}

    /**
     * @inheritDoc
     */
    public function sendTransaction(BlockchainTransactionDTO $transaction): string
    {
        Log::channel('blockchain')->info('Отправка Ethereum транзакции', [
            'from' => $transaction->fromAddress,
            'to' => $transaction->toAddress,
            'amount' => $transaction->amount,
        ]);

        // Здесь была бы реальная отправка транзакции через web3
        // Для демо возвращаем mock хеш
        $txHash = '0x' . bin2hex(random_bytes(32));

        Log::channel('blockchain')->info('Ethereum транзакция отправлена', [
            'tx_hash' => $txHash,
        ]);

        return $txHash;
    }

    /**
     * @inheritDoc
     */
    public function getTransactionStatus(string $hash): string
    {
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->rpcUrl, [
                'jsonrpc' => '2.0',
                'method' => 'eth_getTransactionReceipt',
                'params' => [$hash],
                'id' => 1,
            ]);

            $result = $response->json('result');

            if ($result === null) {
                return 'pending';
            }

            $status = hexdec($result['status'] ?? '0x0');

            return $status === 1 ? 'confirmed' : 'failed';
        } catch (\Throwable $e) {
            Log::channel('blockchain')->error('Ошибка получения статуса транзакции', [
                'hash' => $hash,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * @inheritDoc
     */
    public function getConfirmations(string $hash): int
    {
        try {
            // Получаем номер блока транзакции
            $txResponse = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->rpcUrl, [
                'jsonrpc' => '2.0',
                'method' => 'eth_getTransactionReceipt',
                'params' => [$hash],
                'id' => 1,
            ]);

            $txResult = $txResponse->json('result');

            if ($txResult === null) {
                return 0;
            }

            $txBlockNumber = hexdec($txResult['blockNumber']);

            // Получаем текущий номер блока
            $blockResponse = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->rpcUrl, [
                'jsonrpc' => '2.0',
                'method' => 'eth_blockNumber',
                'params' => [],
                'id' => 2,
            ]);

            $currentBlock = hexdec($blockResponse->json('result'));

            return max(0, $currentBlock - $txBlockNumber + 1);
        } catch (\Throwable $e) {
            Log::channel('blockchain')->error('Ошибка получения подтверждений', [
                'hash' => $hash,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * @inheritDoc
     */
    public function getBalance(string $address): WalletBalanceDTO
    {
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->rpcUrl, [
                'jsonrpc' => '2.0',
                'method' => 'eth_getBalance',
                'params' => [$address, 'latest'],
                'id' => 1,
            ]);

            $balanceHex = $response->json('result');
            $balanceWei = hexdec($balanceHex);
            $balanceEth = bcdiv((string) $balanceWei, bcpow('10', '18'), 18);

            return new WalletBalanceDTO(
                address: $address,
                balance: $balanceEth,
                currency: self::CURRENCY_SYMBOL,
                network: strtolower(self::NETWORK_NAME),
                updatedAt: new \DateTimeImmutable(),
            );
        } catch (\Throwable $e) {
            Log::channel('blockchain')->error('Ошибка получения баланса', [
                'address' => $address,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * @inheritDoc
     */
    public function validateAddress(string $address): bool
    {
        // Базовая валидация формата адреса
        if (!preg_match(self::ADDRESS_REGEX, $address)) {
            return false;
        }

        // Проверка контрольной суммы EIP-55 (упрощённая)
        return $this->validateChecksum($address);
    }

    /**
     * @inheritDoc
     */
    public function getNetworkName(): string
    {
        return self::NETWORK_NAME;
    }

    /**
     * @inheritDoc
     */
    public function getCurrencySymbol(): string
    {
        return self::CURRENCY_SYMBOL;
    }

    /**
     * Валидация контрольной суммы адреса (EIP-55)
     */
    private function validateChecksum(string $address): bool
    {
        // Убираем 0x префикс
        $address = substr($address, 2);

        // Если адрес весь в нижнем или верхнем регистре - валидно
        if ($address === strtolower($address) || $address === strtoupper($address)) {
            return true;
        }

        // Проверка EIP-55 checksum
        $addressLower = strtolower($address);
        $hash = hash('sha3-256', $addressLower);

        for ($i = 0; $i < 40; $i++) {
            $hashChar = hexdec($hash[$i]);
            $addressChar = $address[$i];

            if ($hashChar >= 8) {
                if (strtoupper($addressChar) !== $addressChar) {
                    return false;
                }
            } else {
                if (strtolower($addressChar) !== $addressChar) {
                    return false;
                }
            }
        }

        return true;
    }
}

