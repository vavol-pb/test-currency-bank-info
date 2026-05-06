<?php

namespace App\Http\Controllers;

use App\Http\Requests\NearestBranchesRequest;
use App\Http\Resources\NearestBranchesResource;
use App\Http\Responses\ApiResponse;
use App\Services\BranchService;
use Illuminate\Http\JsonResponse;

class BranchController extends Controller
{
    public function __construct(private readonly BranchService $branches) {}

    public function nearest(NearestBranchesRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $nearest = $this->branches->nearest(
            latitude: (float) $validated['latitude'],
            longitude: (float) $validated['longitude'],
            bank: $validated['bank'] ?? null,
            radiusKm: array_key_exists('radius_km', $validated) ? (float) $validated['radius_km'] : null,
            page: (int) ($validated['page'] ?? 1),
            perPage: (int) ($validated['per_page'] ?? $validated['limit'] ?? 100),
        );

        return ApiResponse::success(new NearestBranchesResource($nearest), meta: $nearest['meta']);
    }
}
