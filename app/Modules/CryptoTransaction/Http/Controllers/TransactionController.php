<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CryptoTransaction\DTO\TransactionDTO;
use App\Modules\CryptoTransaction\Exceptions\DuplicateTransactionException;
use App\Modules\CryptoTransaction\Exceptions\InvalidTransactionStateException;
use App\Modules\CryptoTransaction\Exceptions\TransactionNotFoundException;
use App\Modules\CryptoTransaction\Http\Requests\CreateTransactionRequest;
use App\Modules\CryptoTransaction\Http\Requests\CancelTransactionRequest;
use App\Modules\CryptoTransaction\Http\Resources\TransactionResource;
use App\Modules\CryptoTransaction\Http\Resources\TransactionCollection;
use App\Modules\CryptoTransaction\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class TransactionController
 * 
 * REST API контроллер для работы с транзакциями.
 */
class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactionService,
    ) {}

    /**
     * Получить список транзакций пользователя
     * 
     * @OA\Get(
     *     path="/api/v1/transactions",
     *     summary="Список транзакций",
     *     tags={"Transactions"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", default=15)),
     *     @OA\Response(response=200, description="Success")
     * )
     */
    public function index(Request $request): TransactionCollection
    {
        $userId = $request->user()->id;
        $perPage = $request->integer('per_page', 15);

        $transactions = $this->transactionService->getUserTransactions($userId, $perPage);

        return new TransactionCollection($transactions);
    }

    /**
     * Получить транзакцию по ID
     * 
     * @OA\Get(
     *     path="/api/v1/transactions/{id}",
     *     summary="Детали транзакции",
     *     tags={"Transactions"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Success"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function show(int $id, Request $request): JsonResponse
    {
        try {
            $transaction = $this->transactionService->getTransaction($id);

            // Проверка доступа
            if ($transaction->user_id !== $request->user()->id) {
                return $this->errorResponse('Доступ запрещён', Response::HTTP_FORBIDDEN);
            }

            return $this->successResponse(
                new TransactionResource($transaction)
            );
        } catch (TransactionNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Создать новую транзакцию
     * 
     * @OA\Post(
     *     path="/api/v1/transactions",
     *     summary="Создать транзакцию",
     *     tags={"Transactions"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/CreateTransactionRequest")),
     *     @OA\Response(response=201, description="Created"),
     *     @OA\Response(response=422, description="Validation Error"),
     *     @OA\Response(response=409, description="Duplicate Transaction")
     * )
     */
    public function store(CreateTransactionRequest $request): JsonResponse
    {
        $dto = TransactionDTO::fromArray([
            'user_id' => $request->user()->id,
            ...$request->validated(),
        ]);

        try {
            $transaction = $this->transactionService->createTransaction($dto);

            return $this->successResponse(
                new TransactionResource($transaction),
                'Транзакция создана и поставлена в очередь на обработку',
                Response::HTTP_CREATED
            );
        } catch (DuplicateTransactionException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_CONFLICT, [
                'existing_transaction_id' => $e->getExistingTransactionId(),
            ]);
        }
    }

    /**
     * Отменить транзакцию
     * 
     * @OA\Delete(
     *     path="/api/v1/transactions/{id}",
     *     summary="Отменить транзакцию",
     *     tags={"Transactions"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Success"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Cannot Cancel")
     * )
     */
    public function destroy(int $id, CancelTransactionRequest $request): JsonResponse
    {
        try {
            $transaction = $this->transactionService->getTransaction($id);

            // Проверка доступа
            if ($transaction->user_id !== $request->user()->id) {
                return $this->errorResponse('Доступ запрещён', Response::HTTP_FORBIDDEN);
            }

            $transaction = $this->transactionService->cancelTransaction(
                $id,
                $request->input('reason', '')
            );

            return $this->successResponse(
                new TransactionResource($transaction),
                'Транзакция отменена'
            );
        } catch (TransactionNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        } catch (InvalidTransactionStateException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Получить транзакцию по хешу
     */
    public function showByHash(string $hash, Request $request): JsonResponse
    {
        try {
            $transaction = $this->transactionService->getTransactionByHash($hash);

            if ($transaction->user_id !== $request->user()->id) {
                return $this->errorResponse('Доступ запрещён', Response::HTTP_FORBIDDEN);
            }

            return $this->successResponse(
                new TransactionResource($transaction)
            );
        } catch (TransactionNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Успешный ответ
     */
    private function successResponse(
        mixed $data,
        ?string $message = null,
        int $statusCode = Response::HTTP_OK
    ): JsonResponse {
        $response = ['success' => true, 'data' => $data];

        if ($message !== null) {
            $response['message'] = $message;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Ответ с ошибкой
     */
    private function errorResponse(
        string $message,
        int $statusCode,
        array $extra = []
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            ...$extra,
        ], $statusCode);
    }
}

