<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\UserAdminServiceInterface;
use App\Application\DTOs\CreateUserDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\CreateUserRequest;
use App\Http\Requests\User\UpdateUsuarioRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsuariosController extends Controller
{
    public function __construct(private readonly UserAdminServiceInterface $service) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->service->all()]);
    }

    public function store(CreateUserRequest $request): JsonResponse
    {
        $dto = new CreateUserDTO(
            name: (string) $request->string('nombre'),
            apellido: (string) $request->string('apellido'),
            email: (string) $request->string('correo'),
            password: (string) $request->string('password'),
            idRol: (int) $request->integer('id_rol'),
        );

        $user = $this->service->create($dto);

        return response()->json(['user' => $user], 201);
    }

    public function update(UpdateUsuarioRequest $request, int $id): JsonResponse
    {
        $user = $this->service->update($id, $request->validated());

        return response()->json(['user' => $user]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $actingId = (int) $request->user()->id;
        $this->service->softDelete($id, $actingId);

        return response()->json(['message' => 'Usuario eliminado correctamente.']);
    }
}
