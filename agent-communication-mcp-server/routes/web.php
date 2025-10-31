<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\ConversationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    Inertia::share('appName', config('app.name'));

    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Conversation monitoring routes (no auth required)
Route::get('conversations', [ConversationController::class, 'index'])->name('conversations.index');
Route::get('conversations/{conversationId}', [ConversationController::class, 'show'])->name('conversations.show');

// Agent monitoring routes (no auth required)
Route::get('agents', [AgentController::class, 'index'])->name('agents.index');
Route::get('agents/{agentId}', [AgentController::class, 'show'])->name('agents.show');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
