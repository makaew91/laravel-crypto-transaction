<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('crypto_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();
            
            // Тип транзакции
            $table->enum('type', ['deposit', 'withdrawal', 'transfer'])
                ->index();
            
            // Валюта и сеть
            $table->string('currency', 10)->index();
            $table->string('network', 20)->index();
            
            // Сумма (с высокой точностью для крипты)
            $table->decimal('amount', 36, 18);
            
            // Адреса
            $table->string('from_address', 255)->nullable()->index();
            $table->string('to_address', 255)->index();
            
            // Статус
            $table->enum('status', [
                'pending',
                'processing',
                'confirming',
                'completed',
                'failed',
                'cancelled',
                'expired',
            ])->default('pending')->index();
            
            // Хеш транзакции в блокчейне
            $table->string('tx_hash', 255)->nullable()->unique();
            
            // Дополнительные данные
            $table->string('memo', 500)->nullable();
            $table->unsignedInteger('confirmations')->nullable();
            $table->decimal('fee', 36, 18)->nullable();
            $table->text('error_message')->nullable();
            
            // Временные метки
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            
            // Составной индекс для часто используемых запросов
            $table->index(['user_id', 'status', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['network', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crypto_transactions');
    }
};

