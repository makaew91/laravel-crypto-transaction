<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Database\Factories;

use App\Models\User;
use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use App\Modules\CryptoTransaction\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    private const NETWORKS = ['ethereum', 'bitcoin', 'bsc', 'polygon', 'tron'];
    private const CURRENCIES = ['ETH', 'BTC', 'BNB', 'MATIC', 'TRX', 'USDT'];
    private const TYPES = ['deposit', 'withdrawal', 'transfer'];

    public function definition(): array
    {
        $network = $this->faker->randomElement(self::NETWORKS);

        return [
            'user_id' => User::factory(),
            'type' => $this->faker->randomElement(self::TYPES),
            'currency' => $this->faker->randomElement(self::CURRENCIES),
            'network' => $network,
            'amount' => $this->faker->randomFloat(8, 0.001, 10),
            'from_address' => $this->generateAddress($network),
            'to_address' => $this->generateAddress($network),
            'status' => TransactionStatus::PENDING->value,
            'tx_hash' => null,
            'memo' => $this->faker->optional()->sentence(),
            'confirmations' => null,
            'fee' => null,
            'error_message' => null,
            'processed_at' => null,
        ];
    }

    /**
     * Pending транзакция
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TransactionStatus::PENDING->value,
        ]);
    }

    /**
     * Завершённая транзакция
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TransactionStatus::COMPLETED->value,
            'tx_hash' => '0x' . bin2hex(random_bytes(32)),
            'confirmations' => $this->faker->numberBetween(12, 100),
            'processed_at' => now(),
        ]);
    }

    /**
     * Проваленная транзакция
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TransactionStatus::FAILED->value,
            'error_message' => $this->faker->sentence(),
            'processed_at' => now(),
        ]);
    }

    /**
     * Withdrawal транзакция
     */
    public function withdrawal(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'withdrawal',
        ]);
    }

    /**
     * Deposit транзакция
     */
    public function deposit(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'deposit',
            'from_address' => null,
        ]);
    }

    /**
     * Ethereum транзакция
     */
    public function ethereum(): static
    {
        return $this->state(fn (array $attributes) => [
            'network' => 'ethereum',
            'currency' => 'ETH',
            'from_address' => $this->generateEthereumAddress(),
            'to_address' => $this->generateEthereumAddress(),
        ]);
    }

    /**
     * Bitcoin транзакция
     */
    public function bitcoin(): static
    {
        return $this->state(fn (array $attributes) => [
            'network' => 'bitcoin',
            'currency' => 'BTC',
            'from_address' => $this->generateBitcoinAddress(),
            'to_address' => $this->generateBitcoinAddress(),
        ]);
    }

    /**
     * Сгенерировать адрес для сети
     */
    private function generateAddress(string $network): string
    {
        return match ($network) {
            'ethereum', 'bsc', 'polygon' => $this->generateEthereumAddress(),
            'bitcoin' => $this->generateBitcoinAddress(),
            'tron' => $this->generateTronAddress(),
            default => $this->generateEthereumAddress(),
        };
    }

    private function generateEthereumAddress(): string
    {
        return '0x' . bin2hex(random_bytes(20));
    }

    private function generateBitcoinAddress(): string
    {
        return '1' . substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz123456789'), 0, 33);
    }

    private function generateTronAddress(): string
    {
        return 'T' . substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz123456789'), 0, 33);
    }
}

