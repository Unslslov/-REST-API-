<?php

namespace App\Services;

use App\Models\Organization;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GeoService
{
    /**
     * Поиск организаций в радиусе от точки с использованием Haversine формулы
     */
    public function getOrganizationsInRadius(float $lat, float $lng, float $radiusKm, int $perPage = 15): LengthAwarePaginator
    {
        $this->validateCoordinates($lat, $lng);
        $this->validateRadius($radiusKm);

        // Используем Haversine формулу через raw SQL в Eloquent
        // 6371 — радиус Земли в км
        return Organization::with(['phones', 'activities', 'building'])
            ->join('buildings', 'organizations.building_id', '=', 'buildings.id')
            ->select('organizations.*')
            ->selectRaw("
                6371 * acos(
                    cos(radians(?)) *
                    cos(radians(buildings.latitude)) *
                    cos(radians(buildings.longitude) - radians(?)) +
                    sin(radians(?)) *
                    sin(radians(buildings.latitude))
                ) as distance
            ", [$lat, $lng, $lat])
            ->whereRaw("
                6371 * acos(
                    cos(radians(?)) *
                    cos(radians(buildings.latitude)) *
                    cos(radians(buildings.longitude) - radians(?)) +
                    sin(radians(?)) *
                    sin(radians(buildings.latitude))
                ) <= ?
            ", [$lat, $lng, $lat, $radiusKm])
            ->orderBy('distance')
            ->paginate($perPage);
    }

    /**
     * Поиск организаций в прямоугольной области
     */
    public function getOrganizationsInBoundingBox(
        float $latMin,
        float $lngMin,
        float $latMax,
        float $lngMax,
        int $perPage = 15
    ): LengthAwarePaginator {
        $this->validateBoundingBox($latMin, $lngMin, $latMax, $lngMax);

        return Organization::with(['phones', 'activities', 'building'])
            ->join('buildings', 'organizations.building_id', '=', 'buildings.id')
            ->select('organizations.*')
            ->selectRaw("
                ST_Distance_Sphere(
                    point(buildings.longitude, buildings.latitude),
                    point(?, ?)
                ) / 1000 as distance
            ", [($lngMin + $lngMax) / 2, ($latMin + $latMax) / 2]) // расстояние до центра области
            ->whereBetween('buildings.latitude', [$latMin, $latMax])
            ->whereBetween('buildings.longitude', [$lngMin, $lngMax])
            ->orderBy('distance')
            ->paginate($perPage);
    }

    /**
     * Поиск организаций с дополнительными фильтрами
     */
    public function searchOrganizations(array $params = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Organization::with(['phones', 'activities', 'building'])
            ->join('buildings', 'organizations.building_id', '=', 'buildings.id')
            ->select('organizations.*');

        // Радиусный поиск
        if (isset($params['lat']) && isset($params['lng']) && isset($params['radius'])) {
            $this->validateCoordinates($params['lat'], $params['lng']);
            $this->validateRadius($params['radius']);

            $query->whereRaw($this->getHaversineSql($params['lat'], $params['lng']) . " <= ?", [$params['radius']])
                ->selectRaw($this->getHaversineSql($params['lat'], $params['lng']) . " as distance")
                ->orderBy('distance');
        }

        // Поиск по bounding box
        if (isset($params['lat_min']) && isset($params['lat_max']) &&
            isset($params['lng_min']) && isset($params['lng_max'])) {

            $this->validateBoundingBox(
                $params['lat_min'],
                $params['lng_min'],
                $params['lat_max'],
                $params['lng_max']
            );

            $query->whereBetween('buildings.latitude', [$params['lat_min'], $params['lat_max']])
                ->whereBetween('buildings.longitude', [$params['lng_min'], $params['lng_max']]);
        }

        // Фильтр по активности
        if (isset($params['activity_id'])) {
            $query->whereHas('activities', function ($q) use ($params) {
                $q->where('activities.id', $params['activity_id']);
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Получить ближайшие организации к точке
     */
    public function getNearestOrganizations(float $lat, float $lng, int $limit = 10): array
    {
        $this->validateCoordinates($lat, $lng);

        return Organization::with(['phones', 'activities', 'building'])
            ->join('buildings', 'organizations.building_id', '=', 'buildings.id')
            ->select('organizations.*')
            ->selectRaw($this->getHaversineSql($lat, $lng) . " as distance")
            ->orderBy('distance')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Получить статистику по организациям в области
     */
    public function getGeoStats(array $params = []): array
    {
        $query = Organization::join('buildings', 'organizations.building_id', '=', 'buildings.id');

        // Применяем фильтры
        if (isset($params['lat']) && isset($params['lng']) && isset($params['radius'])) {
            $query->whereRaw($this->getHaversineSql($params['lat'], $params['lng']) . " <= ?", [$params['radius']]);
        }

        if (isset($params['lat_min']) && isset($params['lat_max']) &&
            isset($params['lng_min']) && isset($params['lng_max'])) {
            $query->whereBetween('buildings.latitude', [$params['lat_min'], $params['lat_max']])
                ->whereBetween('buildings.longitude', [$params['lng_min'], $params['lng_max']]);
        }

        return [
            'total_organizations' => $query->count(),
            'avg_latitude' => $query->avg('buildings.latitude'),
            'avg_longitude' => $query->avg('buildings.longitude'),
            'northernmost_lat' => $query->max('buildings.latitude'),
            'southernmost_lat' => $query->min('buildings.latitude'),
            'easternmost_lng' => $query->max('buildings.longitude'),
            'westernmost_lng' => $query->min('buildings.longitude'),
        ];
    }

    /**
     * SQL выражение для Haversine формулы
     */
    private function getHaversineSql(float $lat, float $lng): string
    {
        return "6371 * acos(
            cos(radians({$lat})) *
            cos(radians(buildings.latitude)) *
            cos(radians(buildings.longitude) - radians({$lng})) +
            sin(radians({$lat})) *
            sin(radians(buildings.latitude))
        )";
    }

    /**
     * Валидация координат
     */
    private function validateCoordinates(float $lat, float $lng): void
    {
        $validator = Validator::make([
            'lat' => $lat,
            'lng' => $lng
        ], [
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180'
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    /**
     * Валидация радиуса
     */
    private function validateRadius(float $radiusKm): void
    {
        $validator = Validator::make([
            'radiusKm' => $radiusKm
        ], [
            'radiusKm' => 'required|numeric|min:0'
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    /**
     * Валидация bounding box
     */
    private function validateBoundingBox(float $latMin, float $lngMin, float $latMax, float $lngMax): void
    {
        $validator = Validator::make([
            'latMin' => $latMin,
            'lngMin' => $lngMin,
            'latMax' => $latMax,
            'lngMax' => $lngMax
        ], [
            'latMin' => 'required|numeric|between:-90,90',
            'lngMin' => 'required|numeric|between:-180,180',
            'latMax' => 'required|numeric|between:-90,90',
            'lngMax' => 'required|numeric|between:-180,180'
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        if ($latMin > $latMax || $lngMin > $lngMax) {
            throw ValidationException::withMessages([
                'bounding_box' => ['Invalid bounding box coordinates']
            ]);
        }
    }

    /**
     * Конвертация градусов в радианы
     */
    public function degreesToRadians(float $degrees): float
    {
        return $degrees * pi() / 180;
    }

    /**
     * Расчет расстояния между двумя точками (в км)
     */
    public function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371; // км

        $dLat = $this->degreesToRadians($lat2 - $lat1);
        $dLng = $this->degreesToRadians($lng2 - $lng1);

        $a = sin($dLat/2) * sin($dLat/2) +
            cos($this->degreesToRadians($lat1)) * cos($this->degreesToRadians($lat2)) *
            sin($dLng/2) * sin($dLng/2);

        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }
}
