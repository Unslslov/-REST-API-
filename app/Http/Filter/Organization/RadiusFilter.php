<?php

namespace App\Http\Filter\Organization;

use Illuminate\Database\Eloquent\Builder;

class RadiusFilter
{
    public function handle(Builder $query, \Closure $next)
    {
        $lat = request('lat');
        $lng = request('lng');
        $radius = request('radius'); // в км

        if ($lat && $lng && $radius) {
            $query->whereHas('building', function ($buildingQuery) use ($lat, $lng, $radius) {
                $buildingQuery->whereRaw("
                    6371 * acos(
                        cos(radians(?)) *
                        cos(radians(latitude)) *
                        cos(radians(longitude) - radians(?)) +
                        sin(radians(?)) *
                        sin(radians(latitude))
                    ) <= ?
                ", [$lat, $lng, $lat, $radius]);
            });
        }

        return $next($query);
    }
}
