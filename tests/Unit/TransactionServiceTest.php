<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\CryptoTransaction\Contracts\TransactionRepositoryInterface;
use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use App\Modules\CryptoTransaction\Exceptions\DuplicateTransactionException;
use App\Modules\CryptoTransaction\Exceptions\TransactionNotFoundException;
use App\Modules\CryptoTransaction\Models\Transaction;
use App\Modules\CryptoTransaction\Services\TransactionService;
use App\Modules\CryptoTransaction\Services\TransactionValidationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Class TransactionServiceTest
 * 
 * Unit тесты для TransactionService.
 * Демонстрирует тестирование с использованием моков.
 */
class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    private TransactionRepositoryInterface|MockInterface $repository;
    private TransactionValidationService|MockInterface $validationService;
    private TransactionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(TransactionRepositoryInterface::class);
        $this->validationService = Mockery::mock(TransactionValidationService::class);

        $this->service = new TransactionService(
            $this->repository,
            $this->validationService,
        );
    }

    /** @test */
    public function it_creates_transaction_successfully(): void
    {
        // Arrange
        $dto = $this->createTransactionDTO();
        $transaction = $this->createTransaction($dto);

        $this->validationService
            ->shouldReceive('validate')
            ->once()
            ->with($dto);

        $this->repository
            ->shouldReceive('findDuplicate')
            ->once()
            ->andReturn(null);

        $this->repository
            ->shouldReceive('create')
            ->once()
            ->andReturn($transaction);

        // Act
        $result = $this->service->createTransaction($dto);

        // Assert
        $this->assertInstanceOf(Transaction::class, $result);
        $this->assertEquals($dto->userId, $result->user_id);
        $this->assertEquals($dto->amount, $result->amount);
    }

    /** @test */
    public function it_throws_exception_for_duplicate_transaction(): void
    {
        // Arrange
        $dto = $this->createTransactionDTO();
        $existingTransaction = $this->createTransaction($dto);
        $existingTransaction->id = 999;

        $this->validationService
            ->shouldReceive('validate')
            ->once();

        $this->repository
            ->shouldReceive('findDuplicate')
            ->once()
            ->andReturn($existingTransaction);

        // Assert
        $this->expectException(DuplicateTransactionException::class);

        // Act
        $this->service->createTransaction($dto);
    }

    /** @test */
    public function it_gets_transaction_by_id(): void
    {
        // Arrange
        $transaction = new Transaction();
        $transaction->id = 1;

        $this->repository
            ->shouldReceive('findById')
            ->with(1)
            ->once()
            ->andReturn($transaction);

        // Act
        $result = $this->service->getTransaction(1);

        // Assert
        $this->assertInstanceOf(Transaction::class, $result);
        $this->assertEquals(1, $result->id);
    }

    /** @test */
    public function it_throws_exception_when_transaction_not_found(): void
    {
        // Arrange
        $this->repository
            ->shouldReceive('findById')
            ->with(999)
            ->once()
            ->andReturn(null);

        // Assert
        $this->expectException(TransactionNotFoundException::class);

        // Act
        $this->service->getTransaction(999);
    }

    /** @test */
    public function it_updates_transaction_status(): void
    {
        // Arrange
        $transaction = new Transaction();
        $transaction->id = 1;
        $transaction->status = TransactionStatus::PENDING->value;

        $this->repository
            ->shouldReceive('findById')
            ->with(1)
            ->andReturn($transaction);

        $this->repository
            ->shouldReceive('updateStatus')
            ->with(1, TransactionStatus::COMPLETED->value, null)
            ->once()
            ->andReturn(true);

        // Mock refresh
        $transaction->status = TransactionStatus::COMPLETED->value;

        // Act
        $result = $this->service->updateStatus(1, TransactionStatus::COMPLETED);

        // Assert
        $this->assertEquals(TransactionStatus::COMPLETED->value, $result->status);
    }

    /**
     * Helper: создать TransactionDTO
     */
    private function createTransactionDTO(): TransactionDTO
    {
        return new TransactionDTO(
            id: null,
            userId: 1,
            type: 'withdrawal',
            currency: 'ETH',
            network: 'ethereum',
            amount: '1.5',
            fromAddress: '0x1234567890abcdef1234567890abcdef12345678',
            toAddress: '0xabcdef1234567890abcdef1234567890abcdef12',
            status: TransactionStatus::PENDING->value,
        );
    }

    /**
     * Helper: создать Transaction из DTO
     */
    private function createTransaction(TransactionDTO $dto): Transaction
    {
        $transaction = new Transaction();
        $transaction->id = 1;
        $transaction->user_id = $dto->userId;
        $transaction->type = $dto->type;
        $transaction->currency = $dto->currency;
        $transaction->network = $dto->network;
        $transaction->amount = $dto->amount;
        $transaction->from_address = $dto->fromAddress;
        $transaction->to_address = $dto->toAddress;
        $transaction->status = $dto->status;

        return $transaction;
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}

