<?php

namespace App\Services;

use App\Http\Filter\Organization\ActivityFilter;
use App\Http\Filter\Organization\BuildingFilter;
use App\Http\Filter\Organization\RadiusFilter;
use App\Http\Filter\Organization\NameFilter;
use App\Models\Activity;
use App\Models\Organization;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class OrganizationService
{
    private Pipeline $pipeline;

    public function __construct(Pipeline $pipeline)
    {
        $this->pipeline = $pipeline;
    }

    /**
     * Получить отфильтрованный список организаций
     */
    public function getFilteredOrganizations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Organization::with(['phones', 'activities', 'building']);

        $filteredQuery = $this->applyFilters($query, $filters);

        return $filteredQuery->paginate($perPage);
    }

    /**
     * Применить фильтры к запросу
     */
    public function applyFilters($query, array $filters = [])
    {
        // Устанавливаем фильтры для использования в классах фильтрации
        request()->merge($filters);

        return $this->pipeline
            ->send($query)
            ->through([
                NameFilter::class,
                ActivityFilter::class,
                BuildingFilter::class,
                RadiusFilter::class,
            ])
            ->thenReturn();
    }

    /**
     * Получить организации по ID здания
     */
    public function getOrganizationsByBuilding(int $buildingId, int $perPage = 15): LengthAwarePaginator
    {
        return Organization::with(['phones', 'activities', 'building'])
            ->where('building_id', $buildingId)
            ->paginate($perPage);
    }

    /**
     * Получить организации по ID вида деятельности (включая дочерние)
     */
    public function getOrganizationsByActivity(int $activityId, int $perPage = 15): LengthAwarePaginator
    {
        $childIds = $this->getChildActivityIds($activityId);

        return Organization::with(['phones', 'activities', 'building'])
            ->whereHas('activities', function ($query) use ($childIds) {
                $query->whereIn('id', $childIds);
            })
            ->paginate($perPage);
    }

    /**
     * Получить организацию по ID
     */
    public function getOrganizationById(int $id): ?Organization
    {
        return Organization::with(['phones', 'activities', 'building'])
            ->find($id);
    }

    /**
     * Получить организацию по ID или выбросить исключение
     */
    public function getOrganizationByIdOrFail(int $id): Organization
    {
        return Organization::with(['phones', 'activities', 'building'])
            ->findOrFail($id);
    }

    /**
     * Поиск организаций по названию
     */
    public function searchOrganizationsByName(string $name, int $perPage = 15): LengthAwarePaginator
    {
        return Organization::with(['phones', 'activities', 'building'])
            ->where('name', 'LIKE', "%{$name}%")
            ->paginate($perPage);
    }

    /**
     * Расширенный поиск организаций
     */
    public function searchOrganizations(array $criteria = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Organization::with(['phones', 'activities', 'building']);

        // Поиск по названию
        if (isset($criteria['name'])) {
            $query->where('name', 'LIKE', "%{$criteria['name']}%");
        }

        // Фильтр по зданию
        if (isset($criteria['building_id'])) {
            $query->where('building_id', $criteria['building_id']);
        }

        // Фильтр по виду деятельности
        if (isset($criteria['activity_id'])) {
            $childIds = $this->getChildActivityIds($criteria['activity_id']);
            $query->whereHas('activities', function ($q) use ($childIds) {
                $q->whereIn('id', $childIds);
            });
        }

        // Фильтр по нескольким видам деятельности
        if (isset($criteria['activity_ids']) && is_array($criteria['activity_ids'])) {
            $allChildIds = [];
            foreach ($criteria['activity_ids'] as $activityId) {
                $allChildIds = array_merge($allChildIds, $this->getChildActivityIds($activityId));
            }
            $allChildIds = array_unique($allChildIds);

            $query->whereHas('activities', function ($q) use ($allChildIds) {
                $q->whereIn('id', $allChildIds);
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Получить организации с детальной информацией о здании
     */
    public function getOrganizationsWithBuildingDetails(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Organization::with([
            'phones',
            'activities',
            'building' => function ($query) {
                $query->select('id', 'address', 'latitude', 'longitude');
            }
        ]);

        $filteredQuery = $this->applyFilters($query, $filters);

        return $filteredQuery->paginate($perPage);
    }

    /**
     * Получить статистику по организациям
     */
    public function getOrganizationsStats(array $filters = []): array
    {
        $query = Organization::query();
        $filteredQuery = $this->applyFilters($query, $filters);

        return [
            'total' => $filteredQuery->count(),
            'with_phones' => $filteredQuery->whereHas('phones')->count(),
            'with_activities' => $filteredQuery->whereHas('activities')->count(),
            'by_building' => $filteredQuery->groupBy('building_id')
                ->select('building_id', DB::raw('count(*) as count'))
                ->pluck('count', 'building_id')
                ->toArray(),
        ];
    }

    /**
     * Получить ID всех дочерних видов деятельности
     */
    public function getChildActivityIds(int $parentId): array
    {
        $ids = [$parentId];
        $children = Activity::where('parent_id', $parentId)->pluck('id')->toArray();

        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->getChildActivityIds($childId));
        }

        return $ids;
    }

    /**
     * Получить организации в радиусе от точки
     */
    public function getOrganizationsInRadius(float $lat, float $lon, int $radius, int $perPage = 15): LengthAwarePaginator
    {
        $filters = [
            'lat' => $lat,
            'lon' => $lon,
            'radius' => $radius,
        ];

        return $this->getFilteredOrganizations($filters, $perPage);
    }

    /**
     * Получить случайные организации
     */
    public function getRandomOrganizations(int $limit = 10): Collection
    {
        return Organization::with(['phones', 'activities', 'building'])
            ->inRandomOrder()
            ->limit($limit)
            ->get();
    }

    /**
     * Получить организации с пагинацией и дополнительными данными
     */
    public function getOrganizationsWithPaginationData(array $filters = [], int $perPage = 15): array
    {
        $organizations = $this->getFilteredOrganizations($filters, $perPage);

        return [
            'data' => $organizations->items(),
            'pagination' => [
                'current_page' => $organizations->currentPage(),
                'per_page' => $organizations->perPage(),
                'total' => $organizations->total(),
                'last_page' => $organizations->lastPage(),
                'from' => $organizations->firstItem(),
                'to' => $organizations->lastItem(),
            ]
        ];
    }
}
