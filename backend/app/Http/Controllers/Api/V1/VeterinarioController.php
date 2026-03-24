<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\VeterinarioServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Veterinario\StoreVeterinarioRequest;
use App\Http\Requests\Veterinario\UpdateVeterinarioRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VeterinarioController extends Controller
{
    public function __construct(private readonly VeterinarioServiceInterface $veterinarios) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->veterinarios->all($request->boolean('solo_activos')),
        ]);
    }

    public function store(StoreVeterinarioRequest $request): JsonResponse
    {
        $veterinario = $this->veterinarios->create($request->toDto());

        return response()->json(['veterinario' => $veterinario], 201);
    }

    public function update(UpdateVeterinarioRequest $request, int $id): JsonResponse
    {
        $veterinario = $this->veterinarios->update($id, $request->toDto());

        return response()->json(['veterinario' => $veterinario]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->veterinarios->softDelete($id);

        return response()->json(['message' => 'Veterinario eliminado correctamente.']);
    }
}
