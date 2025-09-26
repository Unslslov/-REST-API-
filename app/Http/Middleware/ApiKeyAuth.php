<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Получаем API ключ из заголовка или query параметра
        $apiKey = $request->header('X-API-Key') ?? $request->get('api_key');

        // Проверяем наличие ключа
        if (!$apiKey) {
            return response()->json([
                'error' => 'API key is required',
                'message' => 'Please provide an API key using X-API-Key header or api_key query parameter'
            ], 401);
        }

        // Проверяем валидность ключа
        $validApiKey = config('app.api_key');

        if (!$validApiKey) {
            return response()->json([
                'error' => 'API key is not configured on server'
            ], 500);
        }

        if ($apiKey !== $validApiKey) {
            return response()->json([
                'error' => 'Invalid API key',
                'message' => 'The provided API key is not valid'
            ], 401);
        }

        return $next($request);
    }
}
