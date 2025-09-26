<?php

namespace App\Services;

use App\Http\Filter\Building\AddressFilter;
use App\Http\Filter\Building\CoordinateRangeFilter;
use App\Http\Resources\BuildingResource;
use App\Models\Building;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Pagination\LengthAwarePaginator;

class BuildingService
{
    private Pipeline $pipeline;

    public function __construct(Pipeline $pipeline)
    {
        $this->pipeline = $pipeline;
    }

    /**
     * Получить отфильтрованный список зданий
     */
    public function getFilteredBuildings(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Building::query();

        $filteredQuery = $this->applyFilters($query, $filters);

        return $filteredQuery->paginate($perPage);
    }

    /**
     * Получить отфильтрованные здания с ресурсами
     */
    public function getFilteredBuildingsWithResources(array $filters = [], int $perPage = 15): array
    {
        $buildings = $this->getFilteredBuildings($filters, $perPage);

        return [
            'data' => BuildingResource::collection($buildings),
            'meta' => [
                'current_page' => $buildings->currentPage(),
                'last_page' => $buildings->lastPage(),
                'per_page' => $buildings->perPage(),
                'total' => $buildings->total(),
                'from' => $buildings->firstItem(),
                'to' => $buildings->lastItem(),
            ],
            'links' => [
                'first' => $buildings->url(1),
                'last' => $buildings->url($buildings->lastPage()),
                'prev' => $buildings->previousPageUrl(),
                'next' => $buildings->nextPageUrl(),
            ]
        ];
    }

    /**
     * Применить фильтры к запросу
     */
    public function applyFilters($query, array $filters = [])
    {
        request()->merge($filters);

        return $this->pipeline
            ->send($query)
            ->through([
                AddressFilter::class,
                CoordinateRangeFilter::class,
            ])
            ->thenReturn();
    }

    /**
     * Получить здания в радиусе от координат
     */
    public function getBuildingsInRadius(float $latitude, float $longitude, float $radiusKm, int $perPage = 15): LengthAwarePaginator
    {
        $filters = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius' => $radiusKm,
        ];

        return $this->getFilteredBuildings($filters, $perPage);
    }

    /**
     * Получить здания по границам координат
     */
    public function getBuildingsInCoordinateRange(
        ?float $latMin = null,
        ?float $latMax = null,
        ?float $lngMin = null,
        ?float $lngMax = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        $filters = array_filter([
            'latitude_min' => $latMin,
            'latitude_max' => $latMax,
            'longitude_min' => $lngMin,
            'longitude_max' => $lngMax,
        ]);

        return $this->getFilteredBuildings($filters, $perPage);
    }

    /**
     * Поиск зданий по адресу
     */
    public function searchBuildingsByAddress(string $address, int $perPage = 15): LengthAwarePaginator
    {
        return $this->getFilteredBuildings(['address' => $address], $perPage);
    }

    /**
     * Получить статистику по отфильтрованным зданиям
     */
    public function getFilteredBuildingsStats(array $filters = []): array
    {
        $query = Building::query();
        $filteredQuery = $this->applyFilters($query, $filters);

        return [
            'total' => $filteredQuery->count(),
            'average_latitude' => $filteredQuery->avg('latitude'),
            'average_longitude' => $filteredQuery->avg('longitude'),
            'min_latitude' => $filteredQuery->min('latitude'),
            'max_latitude' => $filteredQuery->max('latitude'),
            'min_longitude' => $filteredQuery->min('longitude'),
            'max_longitude' => $filteredQuery->max('longitude'),
        ];
    }
}
