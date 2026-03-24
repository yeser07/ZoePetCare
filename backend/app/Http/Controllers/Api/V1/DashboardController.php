<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\DashboardServiceInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardServiceInterface $dashboard) {}

    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'fecha' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        return response()->json($this->dashboard->summary($v['fecha'] ?? null));
    }
}
