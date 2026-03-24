<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\EspecieServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreEspecieRequest;
use App\Http\Requests\Catalog\UpdateEspecieRequest;
use App\Http\Support\PaginatedApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EspecieController extends Controller
{
    public function __construct(private readonly EspecieServiceInterface $especies) {}

    public function lookup(Request $request): JsonResponse
    {
        $v = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $limit = (int) ($v['limit'] ?? 100);
        $q = isset($v['q']) ? trim((string) $v['q']) : null;
        $q = $q === '' ? null : $q;
        $data = $this->especies->lookup($limit, $q)->values()->all();

        return response()->json(['data' => $data]);
    }

    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:255'],
            'with_trashed' => ['sometimes', 'boolean'],
        ]);
        $page = (int) ($v['page'] ?? 1);
        $perPage = (int) ($v['per_page'] ?? 20);
        $q = isset($v['q']) ? trim((string) $v['q']) : null;
        $q = $q === '' ? null : $q;
        $withTrashed = (bool) ($v['with_trashed'] ?? false);
        $paginator = $this->especies->paginate($perPage, $page, $q, $withTrashed);

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function store(StoreEspecieRequest $request): JsonResponse
    {
        $especie = $this->especies->create($request->toDto());

        return response()->json(['especie' => $especie], 201);
    }

    public function update(UpdateEspecieRequest $request, int $id): JsonResponse
    {
        $especie = $this->especies->update($id, $request->validated('nombre_especie'));

        return response()->json(['especie' => $especie]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->especies->delete($id);

        return response()->json(['message' => 'Especie eliminada.']);
    }

    public function restore(int $id): JsonResponse
    {
        $especie = $this->especies->restore($id);

        return response()->json(['especie' => $especie]);
    }
}
