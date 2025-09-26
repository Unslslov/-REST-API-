<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     title="Base Controller",
 *     version="1.0.0"
 * )
 * @OA\SecurityScheme(
 *      securityScheme="ApiKeyAuth",
 *      type="apiKey",
 *      in="header",
 *      name="X-API-Key"
 *  )
 */
abstract class Controller
{
    //
}
