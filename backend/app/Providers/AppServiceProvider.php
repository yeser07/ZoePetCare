<?php

namespace App\Providers;

use App\Domain\Enums\TokenAbility;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureSanctumForRefreshToken();
    }

    private function configureSanctumForRefreshToken(): void
    {
        Sanctum::$accessTokenAuthenticationCallback = function ($accessToken, $isValid) {
            $abilities = collect($accessToken->abilities);
            if ($abilities->contains(TokenAbility::ISSUE_ACCESS_TOKEN->value)) {
                return $accessToken->expires_at && $accessToken->expires_at->isFuture();
            }

            return $isValid;
        };

        Sanctum::$accessTokenRetrievalCallback = function ($request) {
            // Por path: más fiable que routeIs durante el guard en algunos casos.
            if ($request->is('api/v1/auth/refresh')) {
                return $request->cookie('refresh_token') ?? '';
            }

            return $request->bearerToken() ?: ($request->cookie('access_token') ?? '');
        };
    }
}
