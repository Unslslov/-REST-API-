<?php

namespace App\Http\Controllers;

use App\Services\ActivityService;
use Illuminate\Http\JsonResponse;

/**
 * @OA\Tag(
 *     name="Activities",
 *     description="Управление видами деятельности (категориями)"
 * )
 */
class ActivityController extends Controller
{
    private ActivityService $activityService;

    public function __construct(ActivityService $activityService)
    {
        $this->activityService = $activityService;
    }

    /**
     * @OA\Get(
     *     path="/api/activities",
     *     summary="Получить дерево видов деятельности",
     *     description="Возвращает иерархическое дерево видов деятельности с максимальной глубиной 3 уровня",
     *     tags={"Activities"},
     *     security={{"ApiKeyAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Успешный ответ",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="Еда"),
     *                 @OA\Property(property="parent_id", type="integer", nullable=true, example=null),
     *                 @OA\Property(property="level", type="integer", example=1),
     *                 @OA\Property(
     *                     property="children",
     *                     type="array",
     *                     @OA\Items(ref="#/components/schemas/Activity")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function index(): JsonResponse
    {
        $tree = $this->activityService->getFormattedActivityTree();
        return response()->json($tree);
    }
}
