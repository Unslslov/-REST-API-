<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\GeoController;
use App\Http\Controllers\OrganizationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth.api_key')->group(function () {
// Организации
    Route::get('/organizations', [OrganizationController::class, 'index']); // ДОБАВЛЕНО - основной маршрут с фильтрами
    Route::get('/organizations/building/{buildingId}', [OrganizationController::class, 'getByBuilding']);
    Route::get('/organizations/activity/{activityId}', [OrganizationController::class, 'getByActivity']);
    Route::get('/organizations/{id}', [OrganizationController::class, 'show']);
    Route::get('/organizations/search/name/{name}', [OrganizationController::class, 'searchByName']);

// Здания
    Route::get('/buildings', [BuildingController::class, 'index']);

    Route::get('/organizations/geo/radius/{lat}/{lng}/{radiusKm}', [GeoController::class, 'getByRadius']);
    Route::get('/organizations/geo/bbox/{latMin}/{lngMin}/{latMax}/{lngMax}', [GeoController::class, 'getByBoundingBox']);

// Деятельности
    Route::get('/activities', [ActivityController::class, 'index']);
});
