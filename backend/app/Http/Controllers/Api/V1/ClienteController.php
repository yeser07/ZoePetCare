<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\ClienteServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cliente\StoreClienteRequest;
use App\Http\Requests\Cliente\UpdateClienteRequest;
use App\Http\Support\PaginatedApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function __construct(private readonly ClienteServiceInterface $clientes) {}

    public function lookup(Request $request): JsonResponse
    {
        $v = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:300'],
            'solo_activos' => ['sometimes', 'boolean'],
        ]);
        $limit = (int) ($v['limit'] ?? 120);
        $q = isset($v['q']) ? trim((string) $v['q']) : null;
        $q = $q === '' ? null : $q;

        return response()->json([
            'data' => $this->clientes->lookup($q, $limit, $request->boolean('solo_activos'))->values()->all(),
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
        $paginator = $this->clientes->paginate($request->boolean('solo_activos'), $perPage, $page, $q);

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function store(StoreClienteRequest $request): JsonResponse
    {
        $cliente = $this->clientes->create($request->toDto());

        return response()->json(['cliente' => $cliente], 201);
    }

    public function update(UpdateClienteRequest $request, int $id): JsonResponse
    {
        $cliente = $this->clientes->update($id, $request->toDto());

        return response()->json(['cliente' => $cliente]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->clientes->softDelete($id);

        return response()->json(['message' => 'Cliente eliminado correctamente.']);
    }
}
