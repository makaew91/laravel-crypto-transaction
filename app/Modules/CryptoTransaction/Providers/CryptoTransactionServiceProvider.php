<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Providers;

use App\Modules\CryptoTransaction\Contracts\TransactionProcessorInterface;
use App\Modules\CryptoTransaction\Contracts\TransactionRepositoryInterface;
use App\Modules\CryptoTransaction\Events\TransactionCompleted;
use App\Modules\CryptoTransaction\Events\TransactionCreated;
use App\Modules\CryptoTransaction\Events\TransactionFailed;
use App\Modules\CryptoTransaction\Events\TransactionStatusChanged;
use App\Modules\CryptoTransaction\Gateways\BitcoinGateway;
use App\Modules\CryptoTransaction\Gateways\BscGateway;
use App\Modules\CryptoTransaction\Gateways\EthereumGateway;
use App\Modules\CryptoTransaction\Gateways\PolygonGateway;
use App\Modules\CryptoTransaction\Gateways\TronGateway;
use App\Modules\CryptoTransaction\Listeners\SendTransactionNotification;
use App\Modules\CryptoTransaction\Listeners\UpdateUserBalance;
use App\Modules\CryptoTransaction\Models\Transaction;
use App\Modules\CryptoTransaction\Processors\DepositProcessor;
use App\Modules\CryptoTransaction\Processors\TransferProcessor;
use App\Modules\CryptoTransaction\Processors\WithdrawalProcessor;
use App\Modules\CryptoTransaction\Repositories\TransactionRepository;
use App\Modules\CryptoTransaction\Services\TransactionProcessingService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Class CryptoTransactionServiceProvider
 * 
 * Service Provider для модуля криптовалютных транзакций.
 * Регистрирует все зависимости, события, роуты.
 * 
 * Следуя принципам SOLID:
 * - Dependency Inversion: интерфейсы привязаны к реализациям
 * - Single Responsibility: каждый класс имеет одну ответственность
 */
class CryptoTransactionServiceProvider extends ServiceProvider
{
    /**
     * Регистрация сервисов
     */
    public function register(): void
    {
        $this->registerRepositories();
        $this->registerGateways();
        $this->registerProcessors();
        $this->registerServices();
        $this->mergeConfig();
    }

    /**
     * Bootstrap сервисов
     */
    public function boot(): void
    {
        $this->registerRoutes();
        $this->registerEvents();
        $this->registerMigrations();
        $this->publishConfig();
    }

    /**
     * Регистрация репозиториев
     */
    private function registerRepositories(): void
    {
        $this->app->bind(
            TransactionRepositoryInterface::class,
            fn ($app) => new TransactionRepository(new Transaction())
        );
    }

    /**
     * Регистрация blockchain gateways
     */
    private function registerGateways(): void
    {
        $this->app->bind(EthereumGateway::class, function ($app) {
            return new EthereumGateway(
                rpcUrl: config('crypto.ethereum.rpc_url'),
                apiKey: config('crypto.ethereum.api_key'),
            );
        });

        $this->app->bind(BitcoinGateway::class, function ($app) {
            return new BitcoinGateway(
                apiUrl: config('crypto.bitcoin.api_url'),
                apiKey: config('crypto.bitcoin.api_key'),
            );
        });

        $this->app->bind(BscGateway::class, function ($app) {
            return new BscGateway(
                rpcUrl: config('crypto.bsc.rpc_url'),
                apiKey: config('crypto.bsc.api_key'),
            );
        });

        $this->app->bind(PolygonGateway::class, function ($app) {
            return new PolygonGateway(
                rpcUrl: config('crypto.polygon.rpc_url'),
                apiKey: config('crypto.polygon.api_key'),
            );
        });

        $this->app->bind(TronGateway::class, function ($app) {
            return new TronGateway(
                apiUrl: config('crypto.tron.api_url'),
                apiKey: config('crypto.tron.api_key'),
            );
        });
    }

    /**
     * Регистрация процессоров транзакций
     */
    private function registerProcessors(): void
    {
        // Теггируем все процессоры для автоматического внедрения
        $this->app->tag([
            WithdrawalProcessor::class,
            DepositProcessor::class,
            TransferProcessor::class,
        ], 'transaction.processors');
    }

    /**
     * Регистрация сервисов
     */
    private function registerServices(): void
    {
        $this->app->bind(TransactionProcessingService::class, function ($app) {
            return new TransactionProcessingService(
                repository: $app->make(TransactionRepositoryInterface::class),
                transactionService: $app->make(\App\Modules\CryptoTransaction\Services\TransactionService::class),
                processors: $app->tagged('transaction.processors'),
            );
        });
    }

    /**
     * Регистрация роутов
     */
    private function registerRoutes(): void
    {
        Route::group([
            'prefix' => 'api/v1',
            'middleware' => ['api', 'auth:sanctum'],
        ], function () {
            $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
        });
    }

    /**
     * Регистрация событий
     */
    private function registerEvents(): void
    {
        Event::listen(TransactionCreated::class, function ($event) {
            // Логирование или дополнительная обработка
        });

        Event::listen(TransactionCompleted::class, [
            SendTransactionNotification::class,
            UpdateUserBalance::class,
        ]);

        Event::listen(TransactionFailed::class, function ($event) {
            // Уведомление о провале
        });

        Event::listen(TransactionStatusChanged::class, function ($event) {
            // Обновление UI через websocket
        });
    }

    /**
     * Регистрация миграций
     */
    private function registerMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
    }

    /**
     * Merge config
     */
    private function mergeConfig(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../Config/crypto.php',
            'crypto'
        );
    }

    /**
     * Publish config
     */
    private function publishConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../Config/crypto.php' => config_path('crypto.php'),
        ], 'crypto-transaction-config');
    }
}

