<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListBanksRequest;
use App\Http\Resources\BankDetailsResource;
use App\Http\Resources\BankResource;
use App\Http\Responses\ApiResponse;
use App\Services\BankService;
use Illuminate\Http\JsonResponse;

class BankController extends Controller
{
    public function __construct(private readonly BankService $banks)
    {
    }

    public function index(ListBanksRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $banks = $this->banks->list(
            search: $validated['search'] ?? null,
            perPage: (int) ($validated['per_page'] ?? 20),
        );

        return ApiResponse::paginated($banks, BankResource::class);
    }

    public function show(string $bank): JsonResponse
    {
        return ApiResponse::success(new BankDetailsResource($this->banks->details($bank)));
    }
}
