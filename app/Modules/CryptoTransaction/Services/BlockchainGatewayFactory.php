<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Services;

use App\Modules\CryptoTransaction\Contracts\BlockchainGatewayInterface;
use App\Modules\CryptoTransaction\Exceptions\UnsupportedNetworkException;
use Illuminate\Contracts\Container\Container;

/**
 * Class BlockchainGatewayFactory
 * 
 * Фабрика для создания gateway к различным блокчейнам.
 * Factory Pattern + Dependency Injection.
 */
class BlockchainGatewayFactory
{
    /**
     * Маппинг сетей на классы gateway
     */
    private array $gateways = [
        'ethereum' => \App\Modules\CryptoTransaction\Gateways\EthereumGateway::class,
        'bitcoin' => \App\Modules\CryptoTransaction\Gateways\BitcoinGateway::class,
        'bsc' => \App\Modules\CryptoTransaction\Gateways\BscGateway::class,
        'polygon' => \App\Modules\CryptoTransaction\Gateways\PolygonGateway::class,
        'tron' => \App\Modules\CryptoTransaction\Gateways\TronGateway::class,
    ];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * Создать gateway для указанной сети
     * 
     * @throws UnsupportedNetworkException
     */
    public function make(string $network): BlockchainGatewayInterface
    {
        $network = strtolower($network);

        if (!isset($this->gateways[$network])) {
            throw new UnsupportedNetworkException("Сеть '{$network}' не поддерживается");
        }

        return $this->container->make($this->gateways[$network]);
    }

    /**
     * Проверить, поддерживается ли сеть
     */
    public function supports(string $network): bool
    {
        return isset($this->gateways[strtolower($network)]);
    }

    /**
     * Получить список поддерживаемых сетей
     */
    public function getSupportedNetworks(): array
    {
        return array_keys($this->gateways);
    }

    /**
     * Зарегистрировать новый gateway
     * Позволяет расширять фабрику без модификации кода (Open/Closed Principle)
     */
    public function register(string $network, string $gatewayClass): void
    {
        $this->gateways[strtolower($network)] = $gatewayClass;
    }
}

