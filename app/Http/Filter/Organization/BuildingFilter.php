<?php

namespace App\Http\Filter\Organization;

use Illuminate\Database\Eloquent\Builder;

class BuildingFilter
{
    public function handle(Builder $query, \Closure $next)
    {
        $query->when(request('building_id'), function ($q, $buildingId) {
            $q->where('building_id', $buildingId);
        });

        return $next($query);
    }
}
