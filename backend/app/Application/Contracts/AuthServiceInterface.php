<?php

namespace App\Application\Contracts;

use App\Application\DTOs\LoginDTO;
use App\Models\User;

interface AuthServiceInterface
{
    /**
     * @return array{user: User, accessToken: string, refreshToken: string, accessTokenExpiresAt: \Carbon\Carbon, refreshTokenExpiresAt: \Carbon\Carbon}
     */
    public function login(LoginDTO $dto): array;

    /**
     * @return array{accessToken: string, refreshToken: string, accessTokenExpiresAt: \Carbon\Carbon, refreshTokenExpiresAt: \Carbon\Carbon}
     */
    public function refresh(User $user): array;

    public function logout(User $user): void;
}
