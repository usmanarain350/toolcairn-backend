<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ImageJob;
use App\Services\ImageCompressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImageController extends Controller
{
    public function __construct(
        private ImageCompressionService $compressionService,
    ) {}

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp|max:10240', // 10MB
        ]);

        $file = $request->file('file');
        $fileId = Str::uuid()->toString();
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'jpeg') $ext = 'jpg';

        $path = $file->storeAs('uploads/images', $fileId . '.' . $ext);

        $imageJob = ImageJob::create([
            'file_id' => $fileId,
            'original_name' => $file->getClientOriginalName(),
            'original_size' => $file->getSize(),
            'format' => $ext,
            'upload_path' => $path,
            'ip_address' => $request->ip(),
            'expires_at' => now()->addHour(),
        ]);

        return response()->json([
            'file_id' => $imageJob->file_id,
            'original_name' => $imageJob->original_name,
            'original_size' => $imageJob->original_size,
            'format' => $imageJob->format,
        ]);
    }

    public function compress(Request $request): JsonResponse
    {
        $request->validate([
            'file_id' => 'required|uuid|exists:image_jobs,file_id',
            'quality' => 'required|integer|min:10|max:100',
        ]);

        $imageJob = ImageJob::where('file_id', $request->file_id)
            ->where('status', 'uploaded')
            ->firstOrFail();

        $imageJob->update([
            'status' => 'processing',
            'quality' => $request->quality,
        ]);

        try {
            $result = $this->compressionService->compress(
                storage_path('app/private/' . $imageJob->upload_path),
                $request->quality,
                $imageJob->format,
            );

            // If compressed is larger, use original
            if ($result['size'] >= $imageJob->original_size) {
                $result['path'] = $imageJob->upload_path;
                $result['size'] = $imageJob->original_size;
            }

            $imageJob->update([
                'status' => 'done',
                'compressed_path' => $result['path'],
                'compressed_size' => $result['size'],
            ]);

            $reductionPercent = max(0, round((1 - $result['size'] / $imageJob->original_size) * 100, 1));

            return response()->json([
                'compressed_file_id' => $imageJob->file_id,
                'compressed_size' => $result['size'],
                'original_size' => $imageJob->original_size,
                'reduction_percent' => $reductionPercent,
                'download_url' => url("/api/v1/image/download/{$imageJob->file_id}"),
            ]);
        } catch (\Exception $e) {
            $imageJob->update(['status' => 'failed']);

            return response()->json([
                'success' => false,
                'message' => 'Compression failed. Please try again.',
            ], 500);
        }
    }

    public function download(string $fileId): BinaryFileResponse|JsonResponse
    {
        $imageJob = ImageJob::where('file_id', $fileId)
            ->where('status', 'done')
            ->first();

        if (!$imageJob || !$imageJob->compressed_path) {
            return response()->json([
                'success' => false,
                'message' => 'File not found or has expired.',
            ], 404);
        }

        $filePath = storage_path('app/private/' . $imageJob->compressed_path);

        if (!file_exists($filePath)) {
            return response()->json([
                'success' => false,
                'message' => 'File has expired and been deleted.',
            ], 404);
        }

        $ext = pathinfo($imageJob->original_name, PATHINFO_EXTENSION);
        $downloadName = pathinfo($imageJob->original_name, PATHINFO_FILENAME) . '-compressed.' . $ext;

        return response()->download($filePath, $downloadName);
    }
}
