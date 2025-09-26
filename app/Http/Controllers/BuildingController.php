<?php

namespace App\Http\Controllers;

use App\Services\BuildingService;
use App\Http\Resources\BuildingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Buildings",
 *     description="Управление зданиями"
 * )
 */
class BuildingController extends Controller
{
    private BuildingService $buildingService;

    public function __construct(BuildingService $buildingService)
    {
        $this->buildingService = $buildingService;
    }

    /**
     * @OA\Get(
     *     path="/api/buildings",
     *     summary="Получить список зданий с фильтрацией",
     *     tags={"Buildings"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="latitude_min",
     *         in="query",
     *         description="Минимальная широта",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="latitude_max",
     *         in="query",
     *         description="Максимальная широта",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="longitude_min",
     *         in="query",
     *         description="Минимальная долгота",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="longitude_max",
     *         in="query",
     *         description="Максимальная долгота",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="radius",
     *         in="query",
     *         description="Радиус поиска в км",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="address",
     *         in="query",
     *         description="Поиск по адресу",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Количество записей на странице",
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ с пагинацией",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/BuildingResource")),
     *             @OA\Property(property="links", type="object",
     *                 @OA\Property(property="first", type="string", nullable=true),
     *                 @OA\Property(property="last", type="string", nullable=true),
     *                 @OA\Property(property="prev", type="string", nullable=true),
     *                 @OA\Property(property="next", type="string", nullable=true)
     *             ),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="current_page", type="integer"),
     *                 @OA\Property(property="from", type="integer", nullable=true),
     *                 @OA\Property(property="last_page", type="integer"),
     *                 @OA\Property(property="links", type="array", @OA\Items(type="object", @OA\Property(property="url", type="string", nullable=true))),
     *                 @OA\Property(property="path", type="string"),
     *                 @OA\Property(property="per_page", type="integer"),
     *                 @OA\Property(property="to", type="integer", nullable=true),
     *                 @OA\Property(property="total", type="integer")
     *             )
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'latitude_min',
            'latitude_max',
            'longitude_min',
            'longitude_max',
            'radius',
            'address'
        ]);

        $perPage = $request->get('per_page', 15);

        $result = $this->buildingService->getFilteredBuildingsWithResources($filters, $perPage);

        return response()->json($result);
    }

    /**
     * @OA\Get(
     *     path="/api/buildings/stats",
     *     summary="Получить статистику по зданиям",
     *     tags={"Buildings"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="latitude_min",
     *         in="query",
     *         description="Минимальная широта",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Статистика по отфильтрованным зданиям",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="total", type="integer", example=100),
     *             @OA\Property(property="average_latitude", type="number", format="float", example=55.7558),
     *             @OA\Property(property="average_longitude", type="number", format="float", example=37.6173)
     *         )
     *     )
     * )
     */
    public function stats(Request $request): JsonResponse
    {
        $filters = $request->only([
            'latitude_min',
            'latitude_max',
            'longitude_min',
            'longitude_max',
            'radius',
            'address'
        ]);

        $stats = $this->buildingService->getFilteredBuildingsStats($filters);

        return response()->json($stats);
    }
}
