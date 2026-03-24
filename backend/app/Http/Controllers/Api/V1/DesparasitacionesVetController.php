<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\DesparasitacionVetServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Desparasitacion\StoreDesparasitacionVetRequest;
use App\Http\Support\PaginatedApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesparasitacionesVetController extends Controller
{
    public function __construct(
        private readonly DesparasitacionVetServiceInterface $desparasitaciones,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $page = (int) ($v['page'] ?? 1);
        $perPage = (int) ($v['per_page'] ?? 15);
        $q = isset($v['q']) ? trim((string) $v['q']) : null;
        $q = $q === '' ? null : $q;
        $paginator = $this->desparasitaciones->paginate($perPage, $page, $q);

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function store(StoreDesparasitacionVetRequest $request): JsonResponse
    {
        $desparasitacion = $this->desparasitaciones->create($request->toDto());

        return response()->json(['desparasitacion' => $desparasitacion], 201);
    }
}
