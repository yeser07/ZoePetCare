<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\VacunaVetServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vacuna\StoreVacunaVetRequest;
use App\Http\Support\PaginatedApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VacunasVetController extends Controller
{
    public function __construct(private readonly VacunaVetServiceInterface $vacunas) {}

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
        $paginator = $this->vacunas->paginate($perPage, $page, $q);

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function store(StoreVacunaVetRequest $request): JsonResponse
    {
        $vacuna = $this->vacunas->create($request->toDto());

        return response()->json(['vacuna' => $vacuna], 201);
    }
}
