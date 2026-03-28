<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\PdfMergeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfMergeController extends Controller
{
    public function __construct(
        private PdfMergeService $mergeService,
    ) {}

    public function merge(Request $request): JsonResponse
    {
        $request->validate([
            'files' => 'required|array|min:2|max:20',
            'files.*' => 'required|file|mimes:pdf|max:51200',
        ]);

        $storedPaths = [];
        $totalSize = 0;

        foreach ($request->file('files') as $file) {
            $fileId = Str::uuid()->toString();
            $file->storeAs('uploads/pdf-merge', $fileId . '.pdf');
            $storedPaths[] = storage_path('app/private/uploads/pdf-merge/' . $fileId . '.pdf');
            $totalSize += $file->getSize();
        }

        try {
            $result = $this->mergeService->merge($storedPaths);

            $mergeId = Str::uuid()->toString();
            cache()->put("merge:{$mergeId}", [
                'path' => $result['path'],
                'input_paths' => $storedPaths,
                'original_name' => 'merged.pdf',
            ], now()->addHour());

            return ApiResponse::success([
                'merge_id' => $mergeId,
                'file_count' => count($storedPaths),
                'total_input_size' => $totalSize,
                'merged_size' => $result['size'],
                'download_url' => url("/api/v1/pdf/merge/download/{$mergeId}"),
            ], 'PDFs merged successfully.');
        } catch (\Exception $e) {
            foreach ($storedPaths as $path) {
                @unlink($path);
            }

            return ApiResponse::error('Merge failed. Please try again.');
        }
    }

    public function download(string $mergeId): BinaryFileResponse|JsonResponse
    {
        $data = cache()->get("merge:{$mergeId}");

        if (!$data) {
            return ApiResponse::notFound('File not found or has expired.');
        }

        $filePath = storage_path('app/private/' . $data['path']);

        if (!file_exists($filePath)) {
            return ApiResponse::notFound('File has expired and been deleted.');
        }

        return response()->download($filePath, 'merged.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
