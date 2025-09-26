<?php


namespace App\Http\Filter\Building;

use Illuminate\Database\Eloquent\Builder;

class CoordinateRangeFilter
{
    public function handle(Builder $query, \Closure  $next)
    {
        $query->when(request('latitude_min'), function ($q) {
            $q->where('latitude', '>=', request('latitude_min'));
        })->when(request('latitude_max'), function ($q) {
            $q->where('latitude', '<=', request('latitude_max'));
        })->when(request('longitude_min'), function ($q) {
            $q->where('longitude', '>=', request('longitude_min'));
        })->when(request('longitude_max'), function ($q) {
            $q->where('longitude', '<=', request('longitude_max'));
        });

        return $next($query);
    }
}
