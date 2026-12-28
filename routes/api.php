<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ComponentController;
use App\Http\Controllers\RunController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\TestCaseController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('components', ComponentController::class);

    Route::get('/components/{component}/test-cases', [TestCaseController::class, 'index']);
    Route::post('/components/{component}/test-cases', [TestCaseController::class, 'store']);
    Route::apiResource('test-cases', TestCaseController::class)
        ->only(['show', 'update', 'destroy'])
        ->parameters(['test-cases' => 'testCase']);

    Route::post('/components/{component}/runs', [RunController::class, 'store']);
    Route::get('/runs/{run}', [RunController::class, 'show']);

    Route::get('/stats', StatsController::class);
});
