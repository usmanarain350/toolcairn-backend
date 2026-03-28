<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\PdfJob;
use App\Services\PdfCompressionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfController extends Controller
{
    public function __construct(
        private PdfCompressionService $compressionService,
    ) {}

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:51200',
        ]);

        $file = $request->file('file');
        $fileId = Str::uuid()->toString();
        $path = $file->storeAs('uploads/pdf', $fileId . '.pdf');

        $pdfJob = PdfJob::create([
            'file_id' => $fileId,
            'original_name' => $file->getClientOriginalName(),
            'original_size' => $file->getSize(),
            'upload_path' => $path,
            'ip_address' => $request->ip(),
            'expires_at' => now()->addHour(),
        ]);

        return ApiResponse::success([
            'file_id' => $pdfJob->file_id,
            'original_name' => $pdfJob->original_name,
            'original_size' => $pdfJob->original_size,
        ], 'File uploaded successfully.');
    }

    public function compress(Request $request): JsonResponse
    {
        $request->validate([
            'file_id' => 'required|uuid|exists:pdf_jobs,file_id',
            'compression_level' => 'required|in:low,medium,high',
        ]);

        $pdfJob = PdfJob::where('file_id', $request->file_id)
            ->where('status', 'uploaded')
            ->firstOrFail();

        $pdfJob->update([
            'status' => 'processing',
            'compression_level' => $request->compression_level,
        ]);

        try {
            $result = $this->compressionService->compress(
                storage_path('app/private/' . $pdfJob->upload_path),
                $request->compression_level,
            );

            if ($result['size'] >= $pdfJob->original_size) {
                $result['path'] = $pdfJob->upload_path;
                $result['size'] = $pdfJob->original_size;
            }

            $pdfJob->update([
                'status' => 'done',
                'compressed_path' => $result['path'],
                'compressed_size' => $result['size'],
            ]);

            $reductionPercent = max(0, round((1 - $result['size'] / $pdfJob->original_size) * 100, 1));

            return ApiResponse::success([
                'compressed_file_id' => $pdfJob->file_id,
                'compressed_size' => $result['size'],
                'original_size' => $pdfJob->original_size,
                'reduction_percent' => $reductionPercent,
                'download_url' => url("/api/v1/pdf/download/{$pdfJob->file_id}"),
            ], 'PDF compressed successfully.');
        } catch (\Exception $e) {
            $pdfJob->update(['status' => 'failed']);

            return ApiResponse::error('Compression failed. Please try again.');
        }
    }

    public function download(string $fileId): BinaryFileResponse|JsonResponse
    {
        $pdfJob = PdfJob::where('file_id', $fileId)
            ->where('status', 'done')
            ->first();

        if (!$pdfJob || !$pdfJob->compressed_path) {
            return ApiResponse::notFound('File not found or has expired.');
        }

        $filePath = storage_path('app/private/' . $pdfJob->compressed_path);

        if (!file_exists($filePath)) {
            return ApiResponse::notFound('File has expired and been deleted.');
        }

        $downloadName = pathinfo($pdfJob->original_name, PATHINFO_FILENAME) . '-compressed.pdf';

        return response()->download($filePath, $downloadName, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
