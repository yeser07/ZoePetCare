<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\RecetaVetServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Receta\StoreRecetaVetRequest;
use Illuminate\Http\JsonResponse;

class RecetasVetController extends Controller
{
    public function __construct(private readonly RecetaVetServiceInterface $recetas) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->recetas->all()]);
    }

    public function store(StoreRecetaVetRequest $request): JsonResponse
    {
        $receta = $this->recetas->create($request->toDto());

        return response()->json(['receta' => $receta], 201);
    }
}
