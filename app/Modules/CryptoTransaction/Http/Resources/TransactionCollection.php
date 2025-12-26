<?php

declare(strict_types=1);

namespace App\Modules\CryptoTransaction\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Class TransactionCollection
 * 
 * Collection Resource для списка транзакций с пагинацией.
 */
class TransactionCollection extends ResourceCollection
{
    /**
     * Указываем класс ресурса для элементов
     */
    public $collects = TransactionResource::class;

    /**
     * Преобразование коллекции в массив
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->collection,
            'meta' => $this->getMeta(),
        ];
    }

    /**
     * Мета-информация для пагинации
     */
    private function getMeta(): array
    {
        return [
            'current_page' => $this->resource->currentPage(),
            'last_page' => $this->resource->lastPage(),
            'per_page' => $this->resource->perPage(),
            'total' => $this->resource->total(),
            'from' => $this->resource->firstItem(),
            'to' => $this->resource->lastItem(),
        ];
    }

    /**
     * Дополнительные данные для ответа
     */
    public function with(Request $request): array
    {
        return [
            'success' => true,
            'links' => [
                'first' => $this->resource->url(1),
                'last' => $this->resource->url($this->resource->lastPage()),
                'prev' => $this->resource->previousPageUrl(),
                'next' => $this->resource->nextPageUrl(),
            ],
        ];
    }
}

