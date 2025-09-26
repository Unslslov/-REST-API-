<?php

namespace App\Http\Filter\Organization;

use Illuminate\Database\Eloquent\Builder;

class NameFilter
{
    public function handle(Builder $query, \Closure $next)
    {
        $query->when(request('name'), function ($q, $name) {
            $q->where('name', 'LIKE', "%{$name}%");
        });

        return $next($query);
    }
}
