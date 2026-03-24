<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\ReservaGroomingServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReservaGrooming\CompletarReservaGroomingRequest;
use App\Http\Requests\ReservaGrooming\StoreReservaGroomingRequest;
use App\Http\Support\PaginatedApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservaGroomingController extends Controller
{
    public function __construct(private readonly ReservaGroomingServiceInterface $reservas) {}

    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:255'],
            'estado' => ['nullable', 'string', 'max:32'],
        ]);
        $page = (int) ($v['page'] ?? 1);
        $perPage = (int) ($v['per_page'] ?? 12);
        $q = isset($v['q']) ? trim((string) $v['q']) : null;
        $q = $q === '' ? null : $q;
        $estado = isset($v['estado']) ? trim((string) $v['estado']) : null;
        $estado = $estado === '' ? null : $estado;
        $paginator = $this->reservas->paginate($perPage, $page, $estado, $q);

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function store(StoreReservaGroomingRequest $request): JsonResponse
    {
        $reserva = $this->reservas->create($request->toDto());

        return response()->json(['reserva' => $reserva], 201);
    }

    public function marcarCompletada(CompletarReservaGroomingRequest $request, int $id): JsonResponse
    {
        $reserva = $this->reservas->marcarCompletada($id, $request->toDto());

        return response()->json(['reserva' => $reserva]);
    }

    public function cancelar(int $id): JsonResponse
    {
        $reserva = $this->reservas->cancelar($id);

        return response()->json(['reserva' => $reserva]);
    }
}
