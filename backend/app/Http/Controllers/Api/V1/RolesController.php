<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\RoleServiceInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class RolesController extends Controller
{
    public function __construct(private readonly RoleServiceInterface $roles) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->roles->all()]);
    }
}
