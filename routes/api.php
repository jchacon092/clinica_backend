<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas públicas (sin autenticación)
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

/*
|--------------------------------------------------------------------------
| Rutas protegidas (requieren token Sanctum)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // ── Autenticación ──────────────────────────────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('logout',  [AuthController::class, 'logout']);
        Route::get('me',       [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
    });

    // ── Gestión de usuarios (solo superadministrador) ─────────────────────
    Route::middleware('role:superadministrador')->prefix('users')->group(function () {
        Route::get('/',                             [UserController::class, 'index']);
        Route::post('/',                            [UserController::class, 'store']);
        Route::get('/{user}',                       [UserController::class, 'show']);
        Route::put('/{user}',                       [UserController::class, 'update']);
        Route::patch('/{user}/password',            [UserController::class, 'updatePassword']);
        Route::patch('/{user}/toggle-active',       [UserController::class, 'toggleActive']);
        Route::delete('/{user}',                    [UserController::class, 'destroy']);
    });

    // ── Gestión de roles (solo superadministrador) ────────────────────────
    Route::middleware('role:superadministrador')->prefix('roles')->group(function () {
        Route::get('/',         [RoleController::class, 'index']);
        Route::post('/',        [RoleController::class, 'store']);
        Route::get('/{role}',   [RoleController::class, 'show']);
        Route::put('/{role}',   [RoleController::class, 'update']);
        Route::delete('/{role}',[RoleController::class, 'destroy']);
    });

    // ── Gestión de permisos (solo superadministrador) ─────────────────────
    Route::middleware('role:superadministrador')->prefix('permissions')->group(function () {
        Route::get('/',                  [PermissionController::class, 'index']);
        Route::post('/',                 [PermissionController::class, 'store']);
        Route::delete('/{permission}',   [PermissionController::class, 'destroy']);
    });
});
