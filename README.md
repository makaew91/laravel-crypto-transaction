# 🚀 Laravel Crypto Transaction Module

Профессиональный модуль обработки криптовалютных транзакций для Laravel, демонстрирующий лучшие практики разработки.

## 📋 Содержание

- [Архитектура](#-архитектура)
- [Принципы разработки](#-принципы-разработки)
- [Структура модуля](#-структура-модуля)
- [Технологии](#-технологии)
- [Установка](#-установка)
- [API](#-api)
- [Очереди](#-очереди)

## 🏗 Архитектура

Модуль построен на основе **модульной архитектуры** с чётким разделением ответственности:

```
┌─────────────────────────────────────────────────────────────┐
│                      HTTP Layer                              │
│  Controller → Request → Resource                             │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                    Service Layer                             │
│  TransactionService → ValidationService → ProcessingService  │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                   Repository Layer                           │
│              TransactionRepository                           │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                  Infrastructure Layer                        │
│  Blockchain Gateways (ETH, BTC, BSC, POLYGON, TRON)         │
└─────────────────────────────────────────────────────────────┘
```

## 🎯 Принципы разработки

### SOLID

| Принцип | Реализация |
|---------|------------|
| **S**ingle Responsibility | Каждый класс имеет одну ответственность: `TransactionService` — бизнес-логика, `TransactionRepository` — работа с БД, `TransactionController` — HTTP |
| **O**pen/Closed | `BlockchainGatewayFactory` позволяет добавлять новые блокчейны без изменения существующего кода |
| **L**iskov Substitution | Все `Gateways` реализуют `BlockchainGatewayInterface` и взаимозаменяемы |
| **I**nterface Segregation | Маленькие, специализированные интерфейсы: `TransactionRepositoryInterface`, `TransactionProcessorInterface` |
| **D**ependency Inversion | Зависимость от абстракций (интерфейсов), а не конкретных реализаций |

### DRY (Don't Repeat Yourself)

- Общая логика вынесена в базовые классы (`TransactionException`)
- Повторяющийся код форматирования в `TransactionResource`
- Централизованная валидация в `TransactionValidationService`

### KISS (Keep It Simple, Stupid)

- Простые, понятные методы с говорящими названиями
- Отсутствие излишней сложности и over-engineering
- Чёткая документация в коде

## 📁 Структура модуля

```
app/Modules/CryptoTransaction/
├── Config/                     # Конфигурация
│   └── crypto.php
├── Contracts/                  # Интерфейсы (SOLID-I, SOLID-D)
│   ├── BlockchainGatewayInterface.php
│   ├── TransactionProcessorInterface.php
│   └── TransactionRepositoryInterface.php
├── Database/
│   └── Migrations/
│       └── 2024_01_01_000001_create_crypto_transactions_table.php
├── DTO/                        # Data Transfer Objects
│   ├── BlockchainTransactionDTO.php
│   ├── ProcessingResultDTO.php
│   ├── TransactionDTO.php
│   ├── TransactionStatus.php   # PHP 8.1 Enum
│   └── WalletBalanceDTO.php
├── Events/                     # События (Event-Driven Architecture)
│   ├── TransactionCompleted.php
│   ├── TransactionCreated.php
│   ├── TransactionFailed.php
│   └── TransactionStatusChanged.php
├── Exceptions/                 # Типизированные исключения
│   ├── DuplicateTransactionException.php
│   ├── InsufficientBalanceException.php
│   ├── InvalidAddressException.php
│   ├── InvalidTransactionStateException.php
│   ├── ProcessingException.php
│   ├── TransactionException.php
│   ├── TransactionNotFoundException.php
│   ├── UnsupportedNetworkException.php
│   └── ValidationException.php
├── Gateways/                   # Blockchain интеграции (SOLID-O)
│   ├── BitcoinGateway.php
│   ├── BscGateway.php
│   ├── EthereumGateway.php
│   ├── PolygonGateway.php
│   └── TronGateway.php
├── Http/
│   ├── Controllers/
│   │   └── TransactionController.php
│   ├── Requests/               # Form Requests для валидации
│   │   ├── CancelTransactionRequest.php
│   │   └── CreateTransactionRequest.php
│   └── Resources/              # API Resources
│       ├── TransactionCollection.php
│       └── TransactionResource.php
├── Jobs/                       # Queue Jobs
│   ├── CheckTransactionConfirmationsJob.php
│   ├── ProcessPendingTransactionsJob.php
│   └── ProcessTransactionJob.php
├── Listeners/                  # Event Listeners
│   ├── SendTransactionNotification.php
│   └── UpdateUserBalance.php
├── Models/
│   └── Transaction.php
├── Notifications/
│   └── TransactionCompletedNotification.php
├── Processors/                 # Strategy Pattern
│   ├── DepositProcessor.php
│   ├── TransferProcessor.php
│   └── WithdrawalProcessor.php
├── Providers/
│   └── CryptoTransactionServiceProvider.php
├── Repositories/
│   └── TransactionRepository.php
├── Routes/
│   └── api.php
└── Services/                   # Business Logic
    ├── BlockchainGatewayFactory.php
    ├── TransactionProcessingService.php
    ├── TransactionService.php
    └── TransactionValidationService.php
```

## 🛠 Технологии

- **PHP 8.2+** — строгая типизация, readonly классы, enums
- **Laravel 10+** — современный фреймворк
- **Laravel Queues** — асинхронная обработка транзакций
- **Laravel Events** — event-driven архитектура
- **Laravel Notifications** — multi-channel уведомления
- **Laravel Broadcasting** — real-time обновления

## 📦 Установка

1. Скопировать модуль в `app/Modules/CryptoTransaction`

2. Зарегистрировать ServiceProvider в `config/app.php`:

```php
'providers' => [
    // ...
    App\Modules\CryptoTransaction\Providers\CryptoTransactionServiceProvider::class,
],
```

3. Опубликовать конфигурацию:

```bash
php artisan vendor:publish --tag=crypto-transaction-config
```

4. Выполнить миграции:

```bash
php artisan migrate
```

5. Настроить `.env`:

```env
ETHEREUM_RPC_URL=https://mainnet.infura.io/v3/YOUR_KEY
ETHEREUM_API_KEY=your_api_key
BSC_RPC_URL=https://bsc-dataseed.binance.org/
TRON_API_URL=https://api.trongrid.io
TRON_API_KEY=your_tron_api_key
```

## 🌐 API

### Endpoints

| Метод | URL | Описание |
|-------|-----|----------|
| `GET` | `/api/v1/transactions` | Список транзакций пользователя |
| `POST` | `/api/v1/transactions` | Создать транзакцию |
| `GET` | `/api/v1/transactions/{id}` | Детали транзакции |
| `DELETE` | `/api/v1/transactions/{id}` | Отменить транзакцию |
| `GET` | `/api/v1/transactions/hash/{hash}` | Поиск по хешу |

### Пример создания транзакции

```bash
curl -X POST /api/v1/transactions \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "withdrawal",
    "currency": "ETH",
    "network": "ethereum",
    "amount": "0.5",
    "from_address": "0x...",
    "to_address": "0x..."
  }'
```

### Пример ответа

```json
{
  "success": true,
  "message": "Транзакция создана и поставлена в очередь на обработку",
  "data": {
    "id": 123,
    "type": "withdrawal",
    "currency": "ETH",
    "network": "ethereum",
    "amount": {
      "raw": "0.5",
      "formatted": "0.5"
    },
    "status": {
      "code": "pending",
      "label": "Ожидает обработки",
      "is_final": false,
      "is_cancellable": true
    },
    "created_at": "2024-01-15T10:30:00Z"
  }
}
```

## ⚙️ Очереди

### Конфигурация очередей

Модуль использует несколько очередей для разных задач:

| Очередь | Назначение | Приоритет |
|---------|------------|-----------|
| `transactions` | Обработка транзакций | Высокий |
| `confirmations` | Проверка подтверждений | Средний |
| `notifications` | Отправка уведомлений | Низкий |
| `high` | Критичные операции (баланс) | Высший |

### Запуск воркеров

```bash
# Для production с Laravel Horizon
php artisan horizon

# Для development
php artisan queue:work --queue=high,transactions,confirmations,notifications
```

### Scheduler

Добавить в `app/Console/Kernel.php`:

```php
$schedule->job(new ProcessPendingTransactionsJob())
    ->everyMinute()
    ->withoutOverlapping();
```

## 🔧 Паттерны проектирования

### Strategy Pattern
Процессоры транзакций (`WithdrawalProcessor`, `DepositProcessor`, `TransferProcessor`) реализуют общий интерфейс, позволяя гибко обрабатывать разные типы транзакций.

### Factory Pattern
`BlockchainGatewayFactory` создаёт нужный gateway в зависимости от сети блокчейна.

### Repository Pattern
`TransactionRepository` инкапсулирует логику работы с БД, делая код тестируемым и независимым от ORM.

### DTO Pattern
Immutable объекты для безопасной передачи данных между слоями приложения.

## 📝 Лицензия

MIT License

---

**Автор:** Portfolio Demo  
**Версия:** 1.0.0  
**Laravel:** 10+  
**PHP:** 8.2+

