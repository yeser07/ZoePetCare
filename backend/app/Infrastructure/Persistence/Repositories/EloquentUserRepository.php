<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\UserRepositoryInterface;
use App\Models\User;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::with('role')->where('email', $email)->first();
    }

    public function findById(int $id): ?User
    {
        return User::with('role')->find($id);
    }
}
