<?php

declare(strict_types=1);

use App\Http\Controllers\AskController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HandoffController;
use App\Http\Controllers\InfoController;
use Illuminate\Support\Facades\Route;

Route::get('/status', [InfoController::class, 'status']);
Route::get('/suggestions', [InfoController::class, 'suggestions']);
Route::get('/quality', [InfoController::class, 'quality']);
Route::get('/documents', [DocumentController::class, 'index']);
Route::get('/documents/{slug}', [DocumentController::class, 'show']);
Route::post('/ask', AskController::class)->middleware('throttle:ask');
Route::post('/handoffs', HandoffController::class)->middleware('throttle:ask');
