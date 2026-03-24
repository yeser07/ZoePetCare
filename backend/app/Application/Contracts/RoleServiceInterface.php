<?php

namespace App\Application\Contracts;

use Illuminate\Support\Collection;

interface RoleServiceInterface
{
    public function all(): Collection;
}
