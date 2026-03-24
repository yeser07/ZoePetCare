<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\ConsultaVetServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Consulta\StoreConsultaVetRequest;
use App\Http\Support\PaginatedApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ConsultasVetController extends Controller
{
    public function __construct(private readonly ConsultaVetServiceInterface $consultas) {}

    public function lookup(Request $request): JsonResponse
    {
        $v = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:400'],
        ]);
        $limit = (int) ($v['limit'] ?? 120);
        $q = isset($v['q']) ? trim((string) $v['q']) : null;
        $q = $q === '' ? null : $q;

        return response()->json([
            'data' => $this->consultas->lookupForApi($limit, $q)->values()->all(),
        ]);
    }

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
        $paginator = $this->consultas->paginateForApi($perPage, $page, $q);

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function store(StoreConsultaVetRequest $request): JsonResponse
    {
        $archivos = $this->normalizeUploadedFiles($request);
        $consulta = $this->consultas->create($request->toDto(), $archivos);

        return response()->json(['consulta' => $consulta], 201);
    }

    /**
     * @return list<UploadedFile>
     */
    private function normalizeUploadedFiles(StoreConsultaVetRequest $request): array
    {
        $raw = $request->file('archivos');
        if ($raw === null) {
            return [];
        }
        if ($raw instanceof UploadedFile) {
            return [$raw];
        }

        return array_values(array_filter($raw, fn ($f) => $f instanceof UploadedFile));
    }
}
