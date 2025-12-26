<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\CryptoTransaction\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Class TransactionApiTest
 * 
 * Feature тесты для Transaction API.
 */
class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_returns_user_transactions(): void
    {
        // Arrange
        Transaction::factory()->count(5)->create([
            'user_id' => $this->user->id,
        ]);

        // Act
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/transactions');

        // Assert
        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'type',
                        'currency',
                        'amount',
                        'status',
                        'created_at',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'total',
                ],
            ]);
    }

    /** @test */
    public function it_creates_transaction(): void
    {
        // Arrange
        $data = [
            'type' => 'withdrawal',
            'currency' => 'ETH',
            'network' => 'ethereum',
            'amount' => '0.5',
            'from_address' => '0x1234567890abcdef1234567890abcdef12345678',
            'to_address' => '0xabcdef1234567890abcdef1234567890abcdef12',
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/transactions', $data);

        // Assert
        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'withdrawal')
            ->assertJsonPath('data.currency', 'ETH');

        $this->assertDatabaseHas('crypto_transactions', [
            'user_id' => $this->user->id,
            'type' => 'withdrawal',
            'currency' => 'ETH',
        ]);
    }

    /** @test */
    public function it_validates_transaction_creation(): void
    {
        // Arrange
        $data = [
            'type' => 'invalid_type',
            'currency' => '',
            'amount' => '-1',
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/transactions', $data);

        // Assert
        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'currency', 'amount']);
    }

    /** @test */
    public function it_shows_transaction_details(): void
    {
        // Arrange
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
        ]);

        // Act
        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/transactions/{$transaction->id}");

        // Assert
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $transaction->id);
    }

    /** @test */
    public function it_returns_404_for_nonexistent_transaction(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/transactions/99999');

        // Assert
        $response->assertNotFound()
            ->assertJsonPath('success', false);
    }

    /** @test */
    public function it_prevents_access_to_other_users_transactions(): void
    {
        // Arrange
        $otherUser = User::factory()->create();
        $transaction = Transaction::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        // Act
        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/transactions/{$transaction->id}");

        // Assert
        $response->assertForbidden();
    }

    /** @test */
    public function it_cancels_pending_transaction(): void
    {
        // Arrange
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'pending',
        ]);

        // Act
        $response = $this->actingAs($this->user)
            ->deleteJson("/api/v1/transactions/{$transaction->id}", [
                'reason' => 'Отмена по запросу пользователя',
            ]);

        // Assert
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status.code', 'cancelled');

        $this->assertDatabaseHas('crypto_transactions', [
            'id' => $transaction->id,
            'status' => 'cancelled',
        ]);
    }

    /** @test */
    public function it_cannot_cancel_completed_transaction(): void
    {
        // Arrange
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'completed',
        ]);

        // Act
        $response = $this->actingAs($this->user)
            ->deleteJson("/api/v1/transactions/{$transaction->id}");

        // Assert
        $response->assertUnprocessable();
    }

    /** @test */
    public function it_requires_authentication(): void
    {
        // Act
        $response = $this->getJson('/api/v1/transactions');

        // Assert
        $response->assertUnauthorized();
    }
}

