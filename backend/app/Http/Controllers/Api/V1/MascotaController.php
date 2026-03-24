<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\MascotaServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mascota\StoreMascotaRequest;
use App\Http\Requests\Mascota\UpdateMascotaRequest;
use App\Http\Support\PaginatedApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MascotaController extends Controller
{
    public function __construct(private readonly MascotaServiceInterface $mascotas) {}

    public function lookup(Request $request): JsonResponse
    {
        $v = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'id_cliente' => ['sometimes', 'nullable', 'integer', 'exists:clientes,id_cliente'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:300'],
            'solo_activos' => ['sometimes', 'boolean'],
        ]);
        $limit = (int) ($v['limit'] ?? 150);
        $q = isset($v['q']) ? trim((string) $v['q']) : null;
        $q = $q === '' ? null : $q;
        $idCliente = isset($v['id_cliente']) ? (int) $v['id_cliente'] : null;

        return response()->json([
            'data' => $this->mascotas->lookup($q, $idCliente, $limit, $request->boolean('solo_activos'))->values()->all(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:255'],
            'solo_activos' => ['sometimes', 'boolean'],
        ]);
        $page = (int) ($v['page'] ?? 1);
        $perPage = (int) ($v['per_page'] ?? 15);
        $q = isset($v['q']) ? trim((string) $v['q']) : null;
        $q = $q === '' ? null : $q;
        $paginator = $this->mascotas->paginate($request->boolean('solo_activos'), $perPage, $page, $q);

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function store(StoreMascotaRequest $request): JsonResponse
    {
        $mascota = $this->mascotas->create($request->toDto());

        return response()->json(['mascota' => $mascota], 201);
    }

    public function update(UpdateMascotaRequest $request, int $id): JsonResponse
    {
        $mascota = $this->mascotas->update($id, $request->toDto());

        return response()->json(['mascota' => $mascota]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->mascotas->softDelete($id);

        return response()->json(['message' => 'Mascota eliminada correctamente.']);
    }
}
