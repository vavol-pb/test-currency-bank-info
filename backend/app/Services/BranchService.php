<?php

namespace App\Services;

use App\Repositories\BranchRepository;

class BranchService
{
    public function __construct(private readonly BranchRepository $branches) {}

    public function nearest(float $latitude, float $longitude, ?string $bank, ?float $radiusKm, int $page = 1, int $perPage = 100): array
    {
        $page = max($page, 1);
        $perPage = min(max($perPage, 1), 100);
        $allBranches = $this->branches
            ->activeWithBanks($bank)
            ->map(function ($branch) use ($latitude, $longitude) {
                $branch->distance_km = round($this->distanceKm($latitude, $longitude, (float) $branch->latitude, (float) $branch->longitude), 3);

                return $branch;
            })
            ->when($radiusKm !== null, fn ($branches) => $branches->filter(fn ($branch): bool => $branch->distance_km <= $radiusKm))
            ->sortBy('distance_km')
            ->values();
        $branches = $allBranches->forPage($page, $perPage)->values();
        $bankCounts = $this->branches->countsByBank($bank);

        return [
            'data' => $branches,
            'meta' => [
                'count' => $allBranches->count(),
                'radius_km' => $radiusKm,
                'total_branches_count' => $bankCounts->sum('branches_count'),
                'banks' => $bankCounts,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => (int) max(1, ceil($allBranches->count() / $perPage)),
                    'per_page' => $perPage,
                    'total' => $allBranches->count(),
                ],
            ],
            'map' => [
                'center' => ['latitude' => $latitude, 'longitude' => $longitude],
                'markers' => $branches->map(fn ($branch): array => [
                    'id' => $branch->id,
                    'latitude' => (float) $branch->latitude,
                    'longitude' => (float) $branch->longitude,
                    'title' => $branch->bank_name.' - '.$branch->name,
                    'address' => $branch->address,
                ]),
            ],
        ];
    }

    private function distanceKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $earthRadius = 6371;
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($lngDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
