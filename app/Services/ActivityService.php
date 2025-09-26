<?php

namespace App\Services;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Collection;

class ActivityService
{
    private const MAX_DEPTH = 3;

    /**
     * Получить иерархическое дерево видов деятельности
     */
    public function getActivityTree(): Collection
    {
        return Activity::with(['children.children.children'])
            ->whereNull('parent_id')
            ->get();
    }

    /**
     * Форматировать дерево видов деятельности
     */
    public function formatActivityTree(Collection $activities): array
    {
        return $activities->map(function ($activity) {
            return $this->formatActivity($activity);
        })->toArray();
    }

    /**
     * Рекурсивно форматируем деятельность с ограничением глубины
     */
    private function formatActivity(Activity $activity, int $currentLevel = 1): array
    {
        $formatted = [
            'id' => $activity->id,
            'name' => $activity->name,
            'parent_id' => $activity->parent_id,
            'level' => $currentLevel,
            'children' => []
        ];

        if ($currentLevel < self::MAX_DEPTH && $activity->children->isNotEmpty()) {
            foreach ($activity->children as $child) {
                $formatted['children'][] = $this->formatActivity($child, $currentLevel + 1);
            }
        }

        return $formatted;
    }

    /**
     * Альтернативный метод: получить уже отформатированное дерево
     */
    public function getFormattedActivityTree(): array
    {
        $activities = $this->getActivityTree();
        return $this->formatActivityTree($activities);
    }
}
