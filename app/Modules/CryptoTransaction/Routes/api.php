<?php

declare(strict_types=1);

use App\Modules\CryptoTransaction\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Crypto Transaction API Routes
|--------------------------------------------------------------------------
|
| Роуты для работы с криптовалютными транзакциями.
| Все роуты защищены middleware auth:sanctum.
|
*/

Route::prefix('transactions')->group(function () {
    // Получить список транзакций пользователя
    Route::get('/', [TransactionController::class, 'index'])
        ->name('transactions.index');

    // Создать новую транзакцию
    Route::post('/', [TransactionController::class, 'store'])
        ->name('transactions.store');

    // Получить транзакцию по хешу
    Route::get('/hash/{hash}', [TransactionController::class, 'showByHash'])
        ->name('transactions.show-by-hash')
        ->where('hash', '[a-fA-F0-9]+');

    // Получить транзакцию по ID
    Route::get('/{id}', [TransactionController::class, 'show'])
        ->name('transactions.show')
        ->whereNumber('id');

    // Отменить транзакцию
    Route::delete('/{id}', [TransactionController::class, 'destroy'])
        ->name('transactions.destroy')
        ->whereNumber('id');
});

