<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Gateways;

/**
 * Class BscGateway
 * 
 * Gateway для Binance Smart Chain.
 * Наследует EthereumGateway, т.к. BSC EVM-совместим.
 */
class BscGateway extends EthereumGateway
{
    private const NETWORK_NAME = 'BSC';
    private const CURRENCY_SYMBOL = 'BNB';

    public function getNetworkName(): string
    {
        return self::NETWORK_NAME;
    }

    public function getCurrencySymbol(): string
    {
        return self::CURRENCY_SYMBOL;
    }
}

