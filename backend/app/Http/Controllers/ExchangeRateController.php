<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChartExchangeRatesRequest;
use App\Http\Requests\CurrentExchangeRatesRequest;
use App\Http\Resources\CurrentExchangeRatesResource;
use App\Http\Resources\ExchangeRateChartResource;
use App\Http\Responses\ApiResponse;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;

class ExchangeRateController extends Controller
{
    public function __construct(private readonly ExchangeRateService $exchangeRates) {}

    public function chart(ChartExchangeRatesRequest $request): JsonResponse
    {
        return ApiResponse::success(new ExchangeRateChartResource($this->exchangeRates->chart($request->validated())));
    }

    public function current(CurrentExchangeRatesRequest $request): JsonResponse
    {
        return ApiResponse::success(new CurrentExchangeRatesResource($this->exchangeRates->current($request->validated())));
    }
}
