<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\HospitalizacionVetServiceInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HospitalizacionesVetController extends Controller
{
    public function __construct(
        private readonly HospitalizacionVetServiceInterface $hospitalizaciones,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->hospitalizaciones->all()]);
    }

    public function darAlta(int $id): JsonResponse
    {
        $result = $this->hospitalizaciones->darAlta($id);

        $payload = ['hospitalizacion' => $result['hospitalizacion']];
        if ($result['already']) {
            $payload['message'] = $result['message'];
        }

        return response()->json($payload);
    }
}
