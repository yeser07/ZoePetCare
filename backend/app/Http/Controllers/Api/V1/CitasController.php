<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\CitaServiceInterface;
use App\Application\DTOs\CreateCitaDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cita\CreateCitaRequest;
use Illuminate\Http\JsonResponse;

class CitasController extends Controller
{
    public function __construct(private readonly CitaServiceInterface $service) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->service->all()]);
    }

    public function store(CreateCitaRequest $request): JsonResponse
    {
        $dto = new CreateCitaDTO(
            idMascota: (int) $request->integer('id_mascota'),
            idVeterinario: $request->input('id_veterinario') ? (int) $request->integer('id_veterinario') : null,
            fechaHora: (string) $request->string('fecha_hora'),
            motivo: (string) $request->string('motivo'),
        );

        $cita = $this->service->create($dto);

        return response()->json(['cita' => $cita], 201);
    }

    public function cancel(int $id): JsonResponse
    {
        $cita = $this->service->cancel($id);

        return response()->json(['cita' => $cita]);
    }
}
