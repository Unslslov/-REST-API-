<?php

namespace App\Http\Filter\Organization;

use Illuminate\Database\Eloquent\Builder;

class ActivityFilter
{
    public function handle(Builder $query, \Closure $next)
    {
        $query->when(request('activity_id'), function ($q, $activityId) {
            $childIds = $this->getChildActivityIds($activityId);
            $q->whereHas('activities', function ($subQuery) use ($childIds) {
                $subQuery->whereIn('activities.id', $childIds); // УКАЗЫВАЕМ ТАБЛИЦУ
            });
        });

        return $next($query);
    }

    private function getChildActivityIds($parentId): array
    {
        $ids = [$parentId];
        $children = \App\Models\Activity::where('parent_id', $parentId)->pluck('id')->toArray();

        foreach ($children as $childId) {
            $ids = array_merge($ids, $this->getChildActivityIds($childId));
        }

        return $ids;
    }
}
