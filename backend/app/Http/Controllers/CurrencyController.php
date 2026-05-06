<?php

namespace App\Http\Controllers;

use App\Http\Resources\CurrencyResource;
use App\Http\Responses\ApiResponse;
use App\Services\CurrencyService;
use Illuminate\Http\JsonResponse;

class CurrencyController extends Controller
{
    public function __construct(private readonly CurrencyService $currencies)
    {
    }

    public function index(): JsonResponse
    {
        return ApiResponse::success(CurrencyResource::collection($this->currencies->list()));
    }
}
