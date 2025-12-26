<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Gateways;

/**
 * Class PolygonGateway
 * 
 * Gateway для Polygon (Matic).
 * Наследует EthereumGateway, т.к. Polygon EVM-совместим.
 */
class PolygonGateway extends EthereumGateway
{
    private const NETWORK_NAME = 'Polygon';
    private const CURRENCY_SYMBOL = 'MATIC';

    public function getNetworkName(): string
    {
        return self::NETWORK_NAME;
    }

    public function getCurrencySymbol(): string
    {
        return self::CURRENCY_SYMBOL;
    }
}

