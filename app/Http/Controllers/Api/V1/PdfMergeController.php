<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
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

            // Store merge info for cleanup
            $mergeId = Str::uuid()->toString();
            cache()->put("merge:{$mergeId}", [
                'path' => $result['path'],
                'input_paths' => $storedPaths,
                'original_name' => 'merged.pdf',
            ], now()->addHour());

            return response()->json([
                'merge_id' => $mergeId,
                'file_count' => count($storedPaths),
                'total_input_size' => $totalSize,
                'merged_size' => $result['size'],
                'download_url' => url("/api/v1/pdf/merge/download/{$mergeId}"),
            ]);
        } catch (\Exception $e) {
            // Cleanup uploaded files on failure
            foreach ($storedPaths as $path) {
                @unlink($path);
            }

            return response()->json([
                'success' => false,
                'message' => 'Merge failed. Please try again.',
            ], 500);
        }
    }

    public function download(string $mergeId): BinaryFileResponse|JsonResponse
    {
        $data = cache()->get("merge:{$mergeId}");

        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'File not found or has expired.',
            ], 404);
        }

        $filePath = storage_path('app/private/' . $data['path']);

        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'File has expired and been deleted.',
            ], 404);
        }

        return response()->download($filePath, 'merged.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
