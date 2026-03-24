<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Application\Contracts\RoleRepositoryInterface;
use App\Models\Role;
use Illuminate\Support\Collection;

class EloquentRoleRepository implements RoleRepositoryInterface
{
    public function allOrderedById(): Collection
    {
        return Role::query()->orderBy('id_rol')->get();
    }
}
