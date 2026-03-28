<?php

use App\Http\Controllers\Api\V1\PdfController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// V1 API Routes
Route::prefix('v1')->group(function () {
    // PDF Tools
    Route::prefix('pdf')->group(function () {
        Route::post('/upload', [PdfController::class, 'upload']);
        Route::post('/compress', [PdfController::class, 'compress']);
        Route::get('/download/{fileId}', [PdfController::class, 'download']);
    });
});
