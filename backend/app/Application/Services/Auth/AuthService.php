<?php

namespace App\Application\Services\Auth;

use App\Application\Contracts\AuthServiceInterface;
use App\Application\Contracts\UserRepositoryInterface;
use App\Application\DTOs\LoginDTO;
use App\Domain\Enums\TokenAbility;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class AuthService implements AuthServiceInterface
{
    private const ACCESS_TOKEN_EXPIRATION_MINUTES = 15;

    private const REFRESH_TOKEN_EXPIRATION_DAYS = 7;

    public function __construct(private readonly UserRepositoryInterface $users) {}

    public function login(LoginDTO $dto): array
    {
        $user = $this->users->findByEmail($dto->email);

        if (! $user || ! Hash::check($dto->password, $user->password)) {
            throw new UnauthorizedHttpException('Bearer', 'Credenciales inválidas.');
        }

        if (! $user->activo) {
            throw new UnauthorizedHttpException('Bearer', 'Usuario inactivo.');
        }

        $user->tokens()->delete();

        return array_merge(
            ['user' => $user],
            $this->generateTokens($user)
        );
    }

    public function refresh(User $user): array
    {
        $user->tokens()->delete();

        return $this->generateTokens($user);
    }

    public function logout(User $user): void
    {
        $user->tokens()->delete();
    }

    /**
     * @return array{accessToken: string, refreshToken: string, accessTokenExpiresAt: Carbon, refreshTokenExpiresAt: Carbon}
     */
    private function generateTokens(User $user): array
    {
        $accessExpiresAt = Carbon::now()->addMinutes(
            (int) config('sanctum.access_token_expiration', self::ACCESS_TOKEN_EXPIRATION_MINUTES)
        );
        $refreshExpiresAt = Carbon::now()->addDays(
            (int) config('sanctum.refresh_token_expiration_days', self::REFRESH_TOKEN_EXPIRATION_DAYS)
        );

        $accessToken = $user->createToken(
            'access_token',
            [TokenAbility::ACCESS_API->value],
            $accessExpiresAt
        );
        $refreshToken = $user->createToken(
            'refresh_token',
            [TokenAbility::ISSUE_ACCESS_TOKEN->value],
            $refreshExpiresAt
        );

        return [
            'accessToken' => $accessToken->plainTextToken,
            'refreshToken' => $refreshToken->plainTextToken,
            'accessTokenExpiresAt' => $accessExpiresAt,
            'refreshTokenExpiresAt' => $refreshExpiresAt,
        ];
    }
}
