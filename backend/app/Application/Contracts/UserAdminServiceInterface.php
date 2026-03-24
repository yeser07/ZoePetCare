<?php

namespace App\Application\Contracts;

use App\Application\DTOs\CreateUserDTO;
use Illuminate\Support\Collection;

interface UserAdminServiceInterface
{
    public function all(): Collection;

    public function create(CreateUserDTO $dto): array;

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function update(int $id, array $validated): array;

    public function softDelete(int $id, int $actingUserId): void;
}
