<?php

use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\DealController;
use App\Http\Controllers\Api\V1\PipelineController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());

    Route::apiResource('contacts', ContactController::class);

    Route::apiResource('deals', DealController::class);
    Route::post('deals/{deal}/outcome', [DealController::class, 'outcome']);
    Route::post('deals/{deal}/stage', [DealController::class, 'moveStage']);

    Route::get('pipelines', [PipelineController::class, 'index']);
    Route::get('pipelines/{pipeline}/board', [PipelineController::class, 'board']);
});
