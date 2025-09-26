<?php

namespace App\Http\Filter\Building;

use Illuminate\Database\Eloquent\Builder;

class AddressFilter
{
    public function handle(Builder $query, $next)
    {
        if (request()->has('address') && !empty(request('address'))) {
            $query->where('address', 'LIKE', '%'.request('address').'%');
        }

        return $next($query);
    }
}
