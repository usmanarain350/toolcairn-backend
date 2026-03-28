<?php

use App\Http\Controllers\Api\V1\ImageController;
use App\Http\Controllers\Api\V1\ImageToPdfController;
use App\Http\Controllers\Api\V1\PdfController;
use App\Http\Controllers\Api\V1\PdfMergeController;
use App\Http\Controllers\Api\V1\PdfProtectController;
use App\Http\Controllers\Api\V1\PdfSplitController;
use App\Http\Controllers\Api\V1\PdfToImageController;
use App\Http\Controllers\Api\V1\WordToPdfController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// V1 API Routes
Route::prefix('v1')->middleware('throttle:10,60')->group(function () {
    // PDF Compress
    Route::prefix('pdf')->group(function () {
        Route::post('/upload', [PdfController::class, 'upload']);
        Route::post('/compress', [PdfController::class, 'compress']);
        Route::get('/download/{fileId}', [PdfController::class, 'download'])
            ->withoutMiddleware('throttle:10,60');
    });

    // PDF Merge
    Route::prefix('pdf/merge')->group(function () {
        Route::post('/', [PdfMergeController::class, 'merge']);
        Route::get('/download/{mergeId}', [PdfMergeController::class, 'download'])
            ->withoutMiddleware('throttle:10,60');
    });

    // PDF Split
    Route::prefix('pdf/split')->group(function () {
        Route::post('/upload', [PdfSplitController::class, 'upload']);
        Route::post('/', [PdfSplitController::class, 'split']);
        Route::get('/download/{splitId}', [PdfSplitController::class, 'download'])
            ->withoutMiddleware('throttle:10,60');
    });

    // PDF Protect
    Route::prefix('pdf/protect')->group(function () {
        Route::post('/', [PdfProtectController::class, 'protect']);
        Route::get('/download/{protectId}', [PdfProtectController::class, 'download'])
            ->withoutMiddleware('throttle:10,60');
    });

    // PDF to Image
    Route::prefix('pdf/to-image')->group(function () {
        Route::post('/', [PdfToImageController::class, 'convert']);
        Route::get('/download/{convertId}', [PdfToImageController::class, 'download'])
            ->withoutMiddleware('throttle:10,60');
    });

    // Image Compress
    Route::prefix('image')->group(function () {
        Route::post('/upload', [ImageController::class, 'upload']);
        Route::post('/compress', [ImageController::class, 'compress']);
        Route::get('/download/{fileId}', [ImageController::class, 'download'])
            ->withoutMiddleware('throttle:10,60');
    });

    // Image to PDF
    Route::prefix('image/to-pdf')->group(function () {
        Route::post('/', [ImageToPdfController::class, 'convert']);
        Route::get('/download/{convertId}', [ImageToPdfController::class, 'download'])
            ->withoutMiddleware('throttle:10,60');
    });

    // Word to PDF
    Route::prefix('word/to-pdf')->group(function () {
        Route::post('/', [WordToPdfController::class, 'convert']);
        Route::get('/download/{convertId}', [WordToPdfController::class, 'download'])
            ->withoutMiddleware('throttle:10,60');
    });
});
