<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TranscriptionController;
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


//API routes here
Route::post('/transcriptions', [TranscriptionController::class, 'store']);
Route::get('/status/{id}', [TranscriptionController::class, 'status']);
Route::post('/transcription-callback', [TranscriptionController::class, 'handleCallback']);
