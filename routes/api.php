<?php

use App\Http\Controllers\Api\AiWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// AI Webhook - Receive face recognition results from Python
Route::post('/ai/process-result', [AiWebhookController::class, 'processResult']);
Route::post('/ai/progress', [AiWebhookController::class, 'updateProgress']);
Route::get('/ai/training-data', [AiWebhookController::class, 'getTrainingData']);
