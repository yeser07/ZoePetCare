<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\RazaServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ListRazasRequest;
use App\Http\Requests\Catalog\StoreRazaRequest;
use App\Http\Requests\Catalog\UpdateRazaRequest;
use App\Http\Support\PaginatedApiResponse;
use Illuminate\Http\JsonResponse;

class RazaController extends Controller
{
    public function __construct(private readonly RazaServiceInterface $razas) {}

    public function index(ListRazasRequest $request): JsonResponse
    {
        $withTrashed = (bool) $request->query('with_trashed', false);
        $paginator = $this->razas->paginate(
            $request->idEspecieFilter(),
            $request->perPage(),
            $request->pageNumber(),
            $request->searchQ(),
            $withTrashed,
        );

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function store(StoreRazaRequest $request): JsonResponse
    {
        $raza = $this->razas->create($request->toDto());

        return response()->json(['raza' => $raza], 201);
    }

    public function update(UpdateRazaRequest $request, int $id): JsonResponse
    {
        $v = $request->validated();
        $raza = $this->razas->update($id, (int) $v['id_especie'], $v['nombre_raza']);

        return response()->json(['raza' => $raza]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->razas->delete($id);

        return response()->json(['message' => 'Raza eliminada.']);
    }

    public function restore(int $id): JsonResponse
    {
        $raza = $this->razas->restore($id);

        return response()->json(['raza' => $raza]);
    }
}
