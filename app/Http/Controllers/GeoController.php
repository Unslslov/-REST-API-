<?php

namespace App\Http\Controllers;

use App\Services\GeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * @OA\Tag(
 *     name="Geo",
 *     description="Географические поиски организаций по координатам"
 * )
 */
class GeoController extends Controller
{
    private GeoService $geoService;

    public function __construct(GeoService $geoService)
    {
        $this->geoService = $geoService;
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/geo/radius/{lat}/{lng}/{radiusKm}",
     *     summary="Поиск организаций в радиусе от точки",
     *     description="Поиск организаций в заданном радиусе (в километрах) от указанных координат с использованием Haversine формулы",
     *     tags={"Geo"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="lat",
     *         in="path",
     *         required=true,
     *         description="Широта центра поиска",
     *         @OA\Schema(type="number", format="float", example=55.7558)
     *     ),
     *     @OA\Parameter(
     *         name="lng",
     *         in="path",
     *         required=true,
     *         description="Долгота центра поиска",
     *         @OA\Schema(type="number", format="float", example=37.6173)
     *     ),
     *     @OA\Parameter(
     *         name="radiusKm",
     *         in="path",
     *         required=true,
     *         description="Радиус поиска в километрах",
     *         @OA\Schema(type="number", format="float", example=5.0)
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
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Organization")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Ошибка валидации координат"
     *     )
     * )
     */
    public function getByRadius(float $lat, float $lng, float $radiusKm, Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $organizations = $this->geoService->getOrganizationsInRadius($lat, $lng, $radiusKm, $perPage);

            return response()->json($organizations);

        } catch (ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/geo/bounding-box/{latMin}/{lngMin}/{latMax}/{lngMax}",
     *     summary="Поиск организаций в прямоугольной области",
     *     description="Поиск организаций в прямоугольной области, заданной минимальными и максимальными координатами",
     *     tags={"Geo"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="latMin",
     *         in="path",
     *         required=true,
     *         description="Минимальная широта (южная граница)",
     *         @OA\Schema(type="number", format="float", example=55.7000)
     *     ),
     *     @OA\Parameter(
     *         name="lngMin",
     *         in="path",
     *         required=true,
     *         description="Минимальная долгота (западная граница)",
     *         @OA\Schema(type="number", format="float", example=37.6000)
     *     ),
     *     @OA\Parameter(
     *         name="latMax",
     *         in="path",
     *         required=true,
     *         description="Максимальная широта (северная граница)",
     *         @OA\Schema(type="number", format="float", example=55.8000)
     *     ),
     *     @OA\Parameter(
     *         name="lngMax",
     *         in="path",
     *         required=true,
     *         description="Максимальная долгота (восточная граница)",
     *         @OA\Schema(type="number", format="float", example=37.7000)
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
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Organization")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Ошибка валидации координат"
     *     )
     * )
     */
    public function getByBoundingBox(
        float $latMin,
        float $lngMin,
        float $latMax,
        float $lngMax,
        Request $request
    ): JsonResponse {
        try {
            $perPage = $request->get('per_page', 15);
            $organizations = $this->geoService->getOrganizationsInBoundingBox(
                $latMin, $lngMin, $latMax, $lngMax, $perPage
            );

            return response()->json($organizations);

        } catch (ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/geo/search",
     *     summary="Расширенный поиск организаций",
     *     tags={"Geo"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Parameter(
     *         name="lat",
     *         in="query",
     *         description="Широта центра поиска",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="lng",
     *         in="query",
     *         description="Долгота центра поиска",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="radius",
     *         in="query",
     *         description="Радиус поиска в км",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="lat_min",
     *         in="query",
     *         description="Минимальная широта",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="lat_max",
     *         in="query",
     *         description="Максимальная широта",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="lng_min",
     *         in="query",
     *         description="Минимальная долгота",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="lng_max",
     *         in="query",
     *         description="Максимальная долгота",
     *         @OA\Schema(type="number", format="float")
     *     ),
     *     @OA\Parameter(
     *         name="activity_id",
     *         in="query",
     *         description="ID вида деятельности",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ"
     *     )
     * )
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $params = $request->only([
                'lat', 'lng', 'radius',
                'lat_min', 'lat_max', 'lng_min', 'lng_max',
                'activity_id'
            ]);

            $perPage = $request->get('per_page', 15);
            $organizations = $this->geoService->searchOrganizations($params, $perPage);

            return response()->json($organizations);

        } catch (ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/organizations/geo/stats",
     *     summary="Статистика по организациям в области",
     *     tags={"Geo"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ"
     *     )
     * )
     */
    public function stats(Request $request): JsonResponse
    {
        try {
            $params = $request->only([
                'lat', 'lng', 'radius',
                'lat_min', 'lat_max', 'lng_min', 'lng_max'
            ]);

            $stats = $this->geoService->getGeoStats($params);

            return response()->json($stats);

        } catch (ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        }
    }
}
