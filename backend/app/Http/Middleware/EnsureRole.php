<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array((string) $user->id_rol, $roles, true)) {
            abort(403, 'No tienes permisos para este recurso.');
        }

        return $next($request);
    }
}
