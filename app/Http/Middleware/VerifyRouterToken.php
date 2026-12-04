<?php

namespace App\Http\Middleware;

use App\Models\Router;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyRouterToken
{
    /**
     * Validate the X-API-Token header and attach the resolved Router model to the request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-API-Token');

        if (! is_string($token) || trim($token) === '') {
            return response()->json([
                'message' => 'Missing X-API-Token header.',
            ], 401);
        }

        $router = Router::query()->where('api_token', trim($token))->first();

        if ($router === null) {
            return response()->json([
                'message' => 'Invalid API token.',
            ], 401);
        }

        $request->attributes->set('router', $router);

        return $next($request);
    }
}
