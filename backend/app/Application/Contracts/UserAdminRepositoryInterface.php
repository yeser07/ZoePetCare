<?php

namespace App\Application\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

interface UserAdminRepositoryInterface
{
    public function all(): Collection;

    public function create(array $data): User;

    public function findOrFail(int $id): User;

    public function softDelete(User $user): void;
}
