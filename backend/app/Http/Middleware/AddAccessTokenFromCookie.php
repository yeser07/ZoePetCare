<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddAccessTokenFromCookie
{
    /**
     * Copia la cookie HttpOnly `access_token` a Authorization: Bearer para que el guard de Sanctum
     * valide el token (igual que si viniera en cabecera). Las rutas protegidas usan auth:sanctum.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Solo refresh_token; si inyectamos access caducado como Bearer, Sanctum falla antes de leer el refresh.
        if ($request->is('api/v1/auth/refresh')) {
            return $next($request);
        }

        if (! $request->bearerToken() && $request->hasCookie('access_token')) {
            $request->headers->set(
                'Authorization',
                'Bearer ' . $request->cookie('access_token')
            );
        }

        return $next($request);
    }
}
