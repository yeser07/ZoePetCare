<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\GroomingServiceInterface;
use App\Application\DTOs\CreateGroomingDTO;
use App\Application\DTOs\OpenJornadaDTO;
use App\Http\Controllers\Controller;
use App\Http\Support\PaginatedApiResponse;
use App\Http\Requests\Grooming\CloseJornadaRequest;
use App\Http\Requests\Grooming\CreateGroomingRequest;
use App\Http\Requests\Grooming\OpenJornadaRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroomingController extends Controller
{
    public function __construct(private readonly GroomingServiceInterface $service) {}

    public function abrirJornada(OpenJornadaRequest $request): JsonResponse
    {
        $dto = new OpenJornadaDTO(
            fechaOperativa: (string) $request->string('fecha_operativa'),
            userId: (int) $request->user()->id,
        );

        $jornada = $this->service->openJornada($dto);

        return response()->json(['jornada' => $jornada], 201);
    }

    public function cerrarJornada(CloseJornadaRequest $request): JsonResponse
    {
        $this->service->closeJornada(
            fechaOperativa: (string) $request->string('fecha_operativa'),
            userId: (int) $request->user()->id,
        );

        return response()->json(['message' => 'Jornada cerrada correctamente.']);
    }

    public function store(CreateGroomingRequest $request): JsonResponse
    {
        $dto = new CreateGroomingDTO(
            idMascota: (int) $request->integer('id_mascota'),
            fechaServicio: (string) $request->string('fecha_servicio'),
            tipoServicio: (string) $request->string('tipo_servicio'),
            observaciones: $request->input('notas_estetica') ?? $request->input('observaciones'),
            idReserva: $request->filled('id_reserva') ? (int) $request->integer('id_reserva') : null,
        );

        $grooming = $this->service->createGrooming($dto);

        return response()->json(['grooming' => $grooming], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $fecha = (string) ($request->query('fecha') ?: now()->toDateString());
        $v = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $page = (int) ($v['page'] ?? 1);
        $perPage = (int) ($v['per_page'] ?? 20);
        $q = isset($v['q']) ? trim((string) $v['q']) : null;
        $q = $q === '' ? null : $q;
        $paginator = $this->service->paginateByFecha($fecha, $perPage, $page, $q);

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function jornadas(Request $request): JsonResponse
    {
        $v = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:120'],
        ]);
        $page = (int) ($v['page'] ?? 1);
        $perPage = (int) ($v['per_page'] ?? 10);
        $paginator = $this->service->paginateJornadas($perPage, $page);

        return response()->json(PaginatedApiResponse::format($paginator));
    }

    public function marcarCompletado(int $id): JsonResponse
    {
        $grooming = $this->service->marcarGroomingCompletado($id);

        return response()->json(['grooming' => $grooming]);
    }
}
