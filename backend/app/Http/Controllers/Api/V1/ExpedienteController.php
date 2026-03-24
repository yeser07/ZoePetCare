<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\ExpedienteServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Expediente\UpdateExpedientePerfilRequest;
use Illuminate\Http\JsonResponse;

class ExpedienteController extends Controller
{
    public function __construct(private readonly ExpedienteServiceInterface $expedientes) {}

    public function showByMascota(int $idMascota): JsonResponse
    {
        return response()->json($this->expedientes->getByMascota($idMascota));
    }

    public function updatePerfilByMascota(UpdateExpedientePerfilRequest $request, int $idMascota): JsonResponse
    {
        $expediente = $this->expedientes->updatePerfilByMascota($idMascota, $request->validated());

        return response()->json(['expediente' => $expediente]);
    }
}
