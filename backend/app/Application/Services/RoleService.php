<?php

namespace App\Application\Services;

use App\Application\Contracts\RoleRepositoryInterface;
use App\Application\Contracts\RoleServiceInterface;
use Illuminate\Support\Collection;

class RoleService implements RoleServiceInterface
{
    public function __construct(private readonly RoleRepositoryInterface $roles) {}

    public function all(): Collection
    {
        return $this->roles->allOrderedById();
    }
}
