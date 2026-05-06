<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class ApiResponse
{
    public static function success(mixed $data = null, ?string $message = null, int $status = 200, array $meta = []): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => self::resolve($data),
            'meta' => (object) $meta,
        ], $status);
    }

    public static function paginated(
        LengthAwarePaginator $paginator,
        string $resourceClass,
        ?string $message = null,
        int $status = 200,
        array $meta = [],
    ): JsonResponse {
        $data = collect($paginator->items())
            ->map(fn (mixed $item): mixed => self::resolve(new $resourceClass($item)))
            ->values()
            ->all();

        return self::success($data, $message, $status, [
            ...$meta,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public static function message(string $message, int $status = 200, array $meta = []): JsonResponse
    {
        return self::success(null, $message, $status, $meta);
    }

    public static function error(string $message, int $status = 400, array $errors = [], array $meta = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => (object) $errors,
            'data' => null,
            'meta' => (object) $meta,
        ], $status);
    }

    private static function resolve(mixed $value): mixed
    {
        if ($value instanceof JsonResource) {
            return $value->resolve(request());
        }

        if ($value instanceof Collection) {
            return $value->map(fn (mixed $item): mixed => self::resolve($item))->values()->all();
        }

        if (is_array($value)) {
            return collect($value)
                ->map(fn (mixed $item): mixed => self::resolve($item))
                ->all();
        }

        return $value;
    }
}
