<?php

namespace App\Http\Controllers;

use App\Services\OrganizationService;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Organizations",
 *     description="Управление организациями"
 * )
 */
class OrganizationController extends Controller
{
    private OrganizationService $organizationService;

    public function __construct(OrganizationService $organizationService)
    {
        $this->organizationService = $organizationService;
    }

    /**
     * @OA\Get(
     *     path="/api/organizations",
     *     summary="Получить список организаций с фильтрацией",
     *     tags={"Organizations"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Количество элементов на странице (по умолчанию 15)",
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="Фильтр по названию организации",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="activity_id",
     *         in="query",
     *         description="Фильтр по ID вида деятельности",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="building_id",
     *         in="query",
     *         description="Фильтр по ID здания",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="lat",
     *         in="query",
     *         description="Широта для фильтрации по радиусу",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="lon",
     *         in="query",
     *         description="Долгота для фильтрации по радиусу",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="radius",
     *         in="query",
     *         description="Радиус в метрах",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Organization")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'name', 'activity_id', 'building_id', 'lat', 'lon', 'radius'
        ]);

        $perPage = $request->get('per_page', 15);

        $organizations = $this->organizationService->getFilteredOrganizations($filters, $perPage);

        return response()->json($organizations);
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/building/{buildingId}",
     *     summary="Получить организации по ID здания",
     *     tags={"Organizations"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="buildingId",
     *         in="path",
     *         required=true,
     *         description="ID здания",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Количество элементов на странице",
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Organization"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Здание не найдено"
     *     )
     * )
     */
    public function getByBuilding(int $buildingId, Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $organizations = $this->organizationService->getOrganizationsByBuilding($buildingId, $perPage);

        return response()->json($organizations);
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/activity/{activityId}",
     *     summary="Получить организации по ID вида деятельности (включая дочерние)",
     *     tags={"Organizations"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="activityId",
     *         in="path",
     *         required=true,
     *         description="ID вида деятельности",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Количество элементов на странице",
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Organization"))
     *         )
     *     )
     * )
     */
    public function getByActivity(int $activityId, Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $organizations = $this->organizationService->getOrganizationsByActivity($activityId, $perPage);

        return response()->json($organizations);
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/{id}",
     *     summary="Получить организацию по ID",
     *     tags={"Organizations"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID организации",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ",
     *         @OA\JsonContent(ref="#/components/schemas/Organization")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Организация не найдена"
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        $organization = $this->organizationService->getOrganizationByIdOrFail($id);

        return response()->json($organization);
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/search/name/{name}",
     *     summary="Поиск организаций по названию",
     *     tags={"Organizations"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="name",
     *         in="path",
     *         required=true,
     *         description="Название организации или его часть",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Количество элементов на странице",
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Organization"))
     *         )
     *     )
     * )
     */
    public function searchByName(string $name, Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $organizations = $this->organizationService->searchOrganizationsByName($name, $perPage);

        return response()->json($organizations);
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/search/advanced",
     *     summary="Расширенный поиск организаций",
     *     tags={"Organizations"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         description="Название организации",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="activity_ids",
     *         in="query",
     *         description="ID видов деятельности (через запятую)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="building_id",
     *         in="query",
     *         description="ID здания",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ"
     *     )
     * )
     */
    public function advancedSearch(Request $request): JsonResponse
    {
        $criteria = $request->only(['name', 'building_id']);

        if ($request->has('activity_ids')) {
            $criteria['activity_ids'] = explode(',', $request->get('activity_ids'));
        }

        $perPage = $request->get('per_page', 15);
        $organizations = $this->organizationService->searchOrganizations($criteria, $perPage);

        return response()->json($organizations);
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/stats/summary",
     *     summary="Статистика по организациям",
     *     tags={"Organizations"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ"
     *     )
     * )
     */
    public function stats(Request $request): JsonResponse
    {
        $filters = $request->only(['activity_id', 'building_id']);
        $stats = $this->organizationService->getOrganizationsStats($filters);

        return response()->json($stats);
    }
}
