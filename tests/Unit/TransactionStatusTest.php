<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\CryptoTransaction\DTO\TransactionStatus;
use PHPUnit\Framework\TestCase;

/**
 * Class TransactionStatusTest
 * 
 * Unit тесты для TransactionStatus enum.
 */
class TransactionStatusTest extends TestCase
{
    /** @test */
    public function it_identifies_final_statuses(): void
    {
        $this->assertTrue(TransactionStatus::COMPLETED->isFinal());
        $this->assertTrue(TransactionStatus::FAILED->isFinal());
        $this->assertTrue(TransactionStatus::CANCELLED->isFinal());
        $this->assertTrue(TransactionStatus::EXPIRED->isFinal());

        $this->assertFalse(TransactionStatus::PENDING->isFinal());
        $this->assertFalse(TransactionStatus::PROCESSING->isFinal());
        $this->assertFalse(TransactionStatus::CONFIRMING->isFinal());
    }

    /** @test */
    public function it_identifies_cancellable_statuses(): void
    {
        $this->assertTrue(TransactionStatus::PENDING->isCancellable());

        $this->assertFalse(TransactionStatus::PROCESSING->isCancellable());
        $this->assertFalse(TransactionStatus::COMPLETED->isCancellable());
        $this->assertFalse(TransactionStatus::FAILED->isCancellable());
    }

    /** @test */
    public function it_identifies_statuses_requiring_processing(): void
    {
        $this->assertTrue(TransactionStatus::PENDING->requiresProcessing());
        $this->assertTrue(TransactionStatus::PROCESSING->requiresProcessing());
        $this->assertTrue(TransactionStatus::CONFIRMING->requiresProcessing());

        $this->assertFalse(TransactionStatus::COMPLETED->requiresProcessing());
        $this->assertFalse(TransactionStatus::FAILED->requiresProcessing());
    }

    /** @test */
    public function it_returns_readable_labels(): void
    {
        $this->assertEquals('Ожидает обработки', TransactionStatus::PENDING->getLabel());
        $this->assertEquals('В обработке', TransactionStatus::PROCESSING->getLabel());
        $this->assertEquals('Завершена', TransactionStatus::COMPLETED->getLabel());
        $this->assertEquals('Ошибка', TransactionStatus::FAILED->getLabel());
    }

    /** @test */
    public function it_returns_css_classes(): void
    {
        $this->assertEquals('badge-warning', TransactionStatus::PENDING->getCssClass());
        $this->assertEquals('badge-success', TransactionStatus::COMPLETED->getCssClass());
        $this->assertEquals('badge-danger', TransactionStatus::FAILED->getCssClass());
    }

    /** @test */
    public function it_creates_from_string_value(): void
    {
        $status = TransactionStatus::from('pending');

        $this->assertEquals(TransactionStatus::PENDING, $status);
        $this->assertEquals('pending', $status->value);
    }
}

