<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use PHPUnit\Framework\TestCase;

/**
 * Class TransactionDTOTest
 * 
 * Unit тесты для TransactionDTO.
 */
class TransactionDTOTest extends TestCase
{
    /** @test */
    public function it_creates_dto_from_array(): void
    {
        // Arrange
        $data = [
            'user_id' => 1,
            'type' => 'withdrawal',
            'currency' => 'ETH',
            'network' => 'ethereum',
            'amount' => '1.5',
            'from_address' => '0x123',
            'to_address' => '0x456',
            'status' => 'pending',
        ];

        // Act
        $dto = TransactionDTO::fromArray($data);

        // Assert
        $this->assertEquals(1, $dto->userId);
        $this->assertEquals('withdrawal', $dto->type);
        $this->assertEquals('ETH', $dto->currency);
        $this->assertEquals('1.5', $dto->amount);
        $this->assertEquals('pending', $dto->status);
    }

    /** @test */
    public function it_creates_dto_with_updated_status(): void
    {
        // Arrange
        $dto = new TransactionDTO(
            id: 1,
            userId: 1,
            type: 'withdrawal',
            currency: 'ETH',
            network: 'ethereum',
            amount: '1.0',
            fromAddress: '0x123',
            toAddress: '0x456',
            status: TransactionStatus::PENDING->value,
        );

        // Act
        $updatedDto = $dto->withStatus(TransactionStatus::COMPLETED->value);

        // Assert
        $this->assertEquals(TransactionStatus::PENDING->value, $dto->status);
        $this->assertEquals(TransactionStatus::COMPLETED->value, $updatedDto->status);
        $this->assertEquals($dto->userId, $updatedDto->userId);
        $this->assertEquals($dto->amount, $updatedDto->amount);
    }

    /** @test */
    public function it_converts_to_array(): void
    {
        // Arrange
        $dto = new TransactionDTO(
            id: 1,
            userId: 1,
            type: 'deposit',
            currency: 'BTC',
            network: 'bitcoin',
            amount: '0.5',
            fromAddress: 'bc1...',
            toAddress: 'bc2...',
            status: 'completed',
        );

        // Act
        $array = $dto->toArray();

        // Assert
        $this->assertIsArray($array);
        $this->assertEquals(1, $array['id']);
        $this->assertEquals(1, $array['user_id']);
        $this->assertEquals('deposit', $array['type']);
        $this->assertEquals('BTC', $array['currency']);
        $this->assertEquals('0.5', $array['amount']);
    }

    /** @test */
    public function it_is_json_serializable(): void
    {
        // Arrange
        $dto = new TransactionDTO(
            id: 1,
            userId: 1,
            type: 'transfer',
            currency: 'USDT',
            network: 'tron',
            amount: '100.0',
            fromAddress: 'T...',
            toAddress: 'T...',
            status: 'pending',
        );

        // Act
        $json = json_encode($dto);
        $decoded = json_decode($json, true);

        // Assert
        $this->assertIsString($json);
        $this->assertEquals('transfer', $decoded['type']);
        $this->assertEquals('100.0', $decoded['amount']);
    }
}

