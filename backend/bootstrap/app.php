<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
         * Sin excluir estas cookies del cifrado, el navegador guarda el valor cifrado. Si la petición
         * no pasa por el stack "stateful" de Sanctum (EncryptCookies), $request->cookie() devuelve
         * ese blob y auth:sanctum no reconoce el token → 401 en /auth/me y el resto de la API.
         */
        $middleware->encryptCookies(except: [
            'access_token',
            'refresh_token',
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'access_token_from_cookie' => \App\Http\Middleware\AddAccessTokenFromCookie::class,
        ]);
        $middleware->statefulApi();

        /*
         * Sin esto, login/refresh/logout fallan con "CSRF token mismatch" cuando el SPA y el API
         * no comparten el mismo "site" (p. ej. http://localhost:5173 → http://127.0.0.1:8000):
         * con SameSite=Lax la cookie de sesión no viaja en POST cross-site y el token XSRF no coincide.
         * Alternativa: abrir el SPA y el API con el mismo host (p. ej. todo 127.0.0.1) o proxy en Vite.
         */
        $middleware->preventRequestForgery(except: [
            'api/v1/auth/login',
            'api/v1/auth/refresh',
            'api/v1/auth/logout',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
