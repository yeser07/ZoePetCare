<?php

use App\Domain\Enums\RoleEnum;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CitasController;
use App\Http\Controllers\Api\V1\ClienteController;
use App\Http\Controllers\Api\V1\ConsultasVetController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DesparasitacionesVetController;
use App\Http\Controllers\Api\V1\EspecieController;
use App\Http\Controllers\Api\V1\ExpedienteController;
use App\Http\Controllers\Api\V1\GroomingController;
use App\Http\Controllers\Api\V1\HospitalizacionesVetController;
use App\Http\Controllers\Api\V1\MascotaController;
use App\Http\Controllers\Api\V1\RazaController;
use App\Http\Controllers\Api\V1\RecetasVetController;
use App\Http\Controllers\Api\V1\ReservaGroomingController;
use App\Http\Controllers\Api\V1\RolesController;
use App\Http\Controllers\Api\V1\UsuariosController;
use App\Http\Controllers\Api\V1\VacunasVetController;
use App\Http\Controllers\Api\V1\VeterinarioController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('access_token_from_cookie')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::post('/auth/refresh', [AuthController::class, 'refresh'])->name('auth.refresh')->middleware('auth:sanctum');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/roles', [RolesController::class, 'index']);

        Route::middleware('role:'.RoleEnum::ADMINISTRADOR->value.','.RoleEnum::VETERINARIO->value.','.RoleEnum::GROOMING->value)->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index']);
            Route::get('/clientes/lookup', [ClienteController::class, 'lookup']);
            Route::get('/clientes', [ClienteController::class, 'index']);
            Route::get('/mascotas/lookup', [MascotaController::class, 'lookup']);
            Route::get('/mascotas', [MascotaController::class, 'index']);
            Route::get('/especies/lookup', [EspecieController::class, 'lookup']);
            Route::get('/especies', [EspecieController::class, 'index']);
            Route::get('/razas', [RazaController::class, 'index']);
        });

        Route::middleware('role:'.RoleEnum::ADMINISTRADOR->value.','.RoleEnum::VETERINARIO->value)->group(function () {
            Route::get('/expedientes/mascota/{idMascota}', [ExpedienteController::class, 'showByMascota']);
            Route::patch('/expedientes/mascota/{idMascota}', [ExpedienteController::class, 'updatePerfilByMascota']);
            Route::get('/veterinarios', [VeterinarioController::class, 'index']);
            Route::get('/consultas/lookup', [ConsultasVetController::class, 'lookup']);
            Route::get('/consultas', [ConsultasVetController::class, 'index']);
            Route::post('/consultas', [ConsultasVetController::class, 'store']);
            Route::get('/vacunas', [VacunasVetController::class, 'index']);
            Route::post('/vacunas', [VacunasVetController::class, 'store']);
            Route::get('/desparasitaciones', [DesparasitacionesVetController::class, 'index']);
            Route::post('/desparasitaciones', [DesparasitacionesVetController::class, 'store']);
            Route::get('/hospitalizaciones', [HospitalizacionesVetController::class, 'index']);
            Route::patch('/hospitalizaciones/{id}/alta', [HospitalizacionesVetController::class, 'darAlta']);
            Route::get('/recetas', [RecetasVetController::class, 'index']);
            Route::post('/recetas', [RecetasVetController::class, 'store']);
            Route::get('/citas', [CitasController::class, 'index']);
        });

        Route::middleware('role:'.RoleEnum::ADMINISTRADOR->value)->group(function () {
            Route::get('/usuarios', [UsuariosController::class, 'index']);
            Route::post('/usuarios', [UsuariosController::class, 'store']);
            Route::patch('/usuarios/{id}', [UsuariosController::class, 'update']);
            Route::delete('/usuarios/{id}', [UsuariosController::class, 'destroy']);
            Route::post('/veterinarios', [VeterinarioController::class, 'store']);
            Route::patch('/veterinarios/{id}', [VeterinarioController::class, 'update']);
            Route::delete('/veterinarios/{id}', [VeterinarioController::class, 'destroy']);
            Route::post('/especies', [EspecieController::class, 'store']);
            Route::patch('/especies/{id}', [EspecieController::class, 'update']);
            Route::delete('/especies/{id}', [EspecieController::class, 'destroy']);
            Route::post('/especies/{id}/restore', [EspecieController::class, 'restore']);
            Route::post('/razas', [RazaController::class, 'store']);
            Route::patch('/razas/{id}', [RazaController::class, 'update']);
            Route::delete('/razas/{id}', [RazaController::class, 'destroy']);
            Route::post('/razas/{id}/restore', [RazaController::class, 'restore']);
            Route::post('/clientes', [ClienteController::class, 'store']);
            Route::patch('/clientes/{id}', [ClienteController::class, 'update']);
            Route::delete('/clientes/{id}', [ClienteController::class, 'destroy']);
            Route::post('/mascotas', [MascotaController::class, 'store']);
            Route::patch('/mascotas/{id}', [MascotaController::class, 'update']);
            Route::delete('/mascotas/{id}', [MascotaController::class, 'destroy']);
            Route::post('/citas', [CitasController::class, 'store']);
            Route::patch('/citas/{id}/cancelar', [CitasController::class, 'cancel']);
            Route::post('/grooming/jornada/abrir', [GroomingController::class, 'abrirJornada']);
            Route::post('/grooming/jornada/cerrar', [GroomingController::class, 'cerrarJornada']);
        });

        Route::middleware('role:'.RoleEnum::ADMINISTRADOR->value.','.RoleEnum::GROOMING->value)->group(function () {
            Route::get('/grooming/jornadas', [GroomingController::class, 'jornadas']);
            Route::get('/grooming', [GroomingController::class, 'index']);
            Route::post('/grooming', [GroomingController::class, 'store']);
            Route::patch('/grooming/{id}/completada', [GroomingController::class, 'marcarCompletado']);
            Route::get('/reservas-grooming', [ReservaGroomingController::class, 'index']);
            Route::post('/reservas-grooming', [ReservaGroomingController::class, 'store']);
            Route::patch('/reservas-grooming/{id}/completada', [ReservaGroomingController::class, 'marcarCompletada']);
            Route::patch('/reservas-grooming/{id}/cancelar', [ReservaGroomingController::class, 'cancelar']);
        });
    });
});
