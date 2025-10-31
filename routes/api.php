<?php

use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\AgentInboxController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Agent inbox polling endpoints
Route::prefix('inbox')->group(function () {
    Route::get('{agentId}/count', [AgentInboxController::class, 'count']);
    Route::post('{agentId}/pop', [AgentInboxController::class, 'pop']);
});

// Agent management endpoints (CRUD)
Route::prefix('agents')->group(function () {
    Route::get('/', [AgentController::class, 'index']);
    Route::post('/', [AgentController::class, 'store']);
    Route::get('{agentId}', [AgentController::class, 'show']);
    Route::post('{agentId}/heartbeat', [AgentController::class, 'heartbeat']);
});
