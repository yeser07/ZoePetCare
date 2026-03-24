<?php

namespace App\Http\Support;

use Illuminate\Pagination\LengthAwarePaginator;

final class PaginatedApiResponse
{
    /**
     * @return array{data: array<int, mixed>, meta: array<string, int|null>}
     */
    public static function format(LengthAwarePaginator $paginator): array
    {
        return [
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }
}
