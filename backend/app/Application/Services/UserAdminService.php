<?php

namespace App\Application\Services;

use App\Application\Contracts\UserAdminRepositoryInterface;
use App\Application\Contracts\UserAdminServiceInterface;
use App\Application\DTOs\CreateUserDTO;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserAdminService implements UserAdminServiceInterface
{
    public function __construct(private readonly UserAdminRepositoryInterface $users) {}

    public function all(): Collection
    {
        return $this->users->all()->map(fn (User $u) => $this->toApiRow($u));
    }

    public function create(CreateUserDTO $dto): array
    {
        return DB::transaction(function () use ($dto) {
            $user = $this->users->create([
                'name' => $dto->name,
                'apellido' => $dto->apellido,
                'email' => $dto->email,
                'password' => bcrypt($dto->password),
                'id_rol' => $dto->idRol,
                'activo' => true,
            ]);

            return $this->toApiRow($user);
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(int $id, array $validated): array
    {
        return DB::transaction(function () use ($id, $validated) {
            $user = $this->users->findOrFail($id);
            $patch = [];
            if (array_key_exists('nombre', $validated)) {
                $patch['name'] = $validated['nombre'];
            }
            if (array_key_exists('apellido', $validated)) {
                $patch['apellido'] = $validated['apellido'];
            }
            if (array_key_exists('correo', $validated)) {
                $patch['email'] = $validated['correo'];
            }
            if (array_key_exists('id_rol', $validated)) {
                $patch['id_rol'] = $validated['id_rol'];
            }
            if (array_key_exists('activo', $validated)) {
                $patch['activo'] = (bool) $validated['activo'];
            }
            if (! empty($validated['password'])) {
                $patch['password'] = bcrypt((string) $validated['password']);
            }
            if ($patch !== []) {
                $user->update($patch);
            }

            return $this->toApiRow($user->fresh('role'));
        });
    }

    public function softDelete(int $id, int $actingUserId): void
    {
        if ($id === $actingUserId) {
            throw new ConflictHttpException('No puedes eliminar tu propio usuario.');
        }
        $user = $this->users->findOrFail($id);
        $this->users->softDelete($user);
    }

    private function toApiRow(User $user): array
    {
        return [
            'id_usuario' => $user->id,
            'nombre' => $user->name,
            'apellido' => $user->apellido,
            'correo' => $user->email,
            'id_rol' => $user->id_rol,
            'activo' => (bool) $user->activo,
        ];
    }
}
