<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\UserAdminRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class EloquentUserAdminRepository implements UserAdminRepositoryInterface
{
    public function all(): Collection
    {
        return User::with('role')->orderByDesc('id')->get();
    }

    public function create(array $data): User
    {
        return User::create($data)->load('role');
    }

    public function findOrFail(int $id): User
    {
        return User::with('role')->findOrFail($id);
    }

    public function softDelete(User $user): void
    {
        $user->delete();
    }
}
