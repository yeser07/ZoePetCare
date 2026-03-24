<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\AuthServiceInterface;
use App\Application\DTOs\LoginDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthServiceInterface $authService) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $dto = new LoginDTO(
            email: (string) $request->string('email'),
            password: (string) $request->string('password'),
            deviceName: (string) ($request->input('device_name') ?: 'frontend-web'),
        );

        $data = $this->authService->login($dto);
        $user = $data['user'];
        unset($data['user']);

        $response = response()->json(['user' => $user]);

        return $this->attachTokenCookies($response, $data);
    }

    public function refresh(Request $request): JsonResponse
    {
        $data = $this->authService->refresh($request->user());

        return $this->attachTokenCookies(response()->json(['message' => 'Tokens renovados.']), $data);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()?->load('role'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        $response = response()->json(['message' => 'Sesión cerrada correctamente.']);

        return $response->cookie('access_token', '', -1)->cookie('refresh_token', '', -1);
    }

    /**
     * @param  array{accessToken: string, refreshToken: string, accessTokenExpiresAt: \Carbon\Carbon, refreshTokenExpiresAt: \Carbon\Carbon}  $data
     */
    private function attachTokenCookies(JsonResponse $response, array $data): JsonResponse
    {
        $accessMinutes = max(1, (int) now()->diffInMinutes($data['accessTokenExpiresAt']));
        $refreshMinutes = max(1, (int) now()->diffInMinutes($data['refreshTokenExpiresAt']));

        return $response
            ->cookie(
                'access_token',
                $data['accessToken'],
                $accessMinutes,
                '/',
                null,
                request()->secure(),
                true,
                false,
                config('session.same_site', 'lax')
            )
            ->cookie(
                'refresh_token',
                $data['refreshToken'],
                $refreshMinutes,
                '/',
                null,
                request()->secure(),
                true,
                false,
                config('session.same_site', 'lax')
            );
    }
}
