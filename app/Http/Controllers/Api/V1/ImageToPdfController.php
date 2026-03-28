<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\ImageToPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImageToPdfController extends Controller
{
    public function __construct(
        private ImageToPdfService $convertService,
    ) {}

    public function convert(Request $request): JsonResponse
    {
        $request->validate([
            'files'   => 'required|array|min:1|max:20',
            'files.*' => 'required|file|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        $storedPaths = [];
        $totalSize = 0;

        foreach ($request->file('files') as $file) {
            $fileId = Str::uuid()->toString();
            $ext = strtolower($file->getClientOriginalExtension());
            $path = $file->storeAs('uploads/image-to-pdf', $fileId . '.' . $ext);
            $storedPaths[] = storage_path('app/private/' . $path);
            $totalSize += $file->getSize();
        }

        try {
            $result = $this->convertService->convert($storedPaths);

            $convertId = Str::uuid()->toString();
            cache()->put("img-to-pdf:{$convertId}", [
                'path'        => $result['path'],
                'input_paths' => $storedPaths,
            ], now()->addHour());

            return ApiResponse::success([
                'convert_id'   => $convertId,
                'image_count'  => count($storedPaths),
                'total_input_size' => $totalSize,
                'pdf_size'     => $result['size'],
                'download_url' => url("/api/v1/image/to-pdf/download/{$convertId}"),
            ], 'Images converted to PDF successfully.');
        } catch (\Exception $e) {
            foreach ($storedPaths as $path) {
                @unlink($path);
            }

            return ApiResponse::error('Conversion failed. Please try again.');
        }
    }

    public function download(string $convertId): BinaryFileResponse|JsonResponse
    {
        $data = cache()->get("img-to-pdf:{$convertId}");

        if (!$data) {
            return ApiResponse::notFound('File not found or has expired.');
        }

        $filePath = storage_path('app/private/' . $data['path']);

        if (!file_exists($filePath)) {
            return ApiResponse::notFound('File has expired and been deleted.');
        }

        return response()->download($filePath, 'images.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
