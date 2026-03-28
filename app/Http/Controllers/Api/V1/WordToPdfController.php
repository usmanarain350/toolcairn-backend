<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\WordToPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WordToPdfController extends Controller
{
    public function __construct(
        private WordToPdfService $convertService,
    ) {}

    public function convert(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:doc,docx,odt,rtf|max:20480',
        ]);

        $file = $request->file('file');
        $fileId = Str::uuid()->toString();
        $ext = strtolower($file->getClientOriginalExtension());
        $storedPath = $file->storeAs('uploads/word-to-pdf', $fileId . '.' . $ext);
        $fullPath = storage_path('app/private/' . $storedPath);

        try {
            $result = $this->convertService->convert($fullPath);

            $convertId = Str::uuid()->toString();
            cache()->put("word-to-pdf:{$convertId}", [
                'path'         => $result['path'],
                'input_path'   => $fullPath,
                'original_name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '.pdf',
            ], now()->addHour());

            return ApiResponse::success([
                'convert_id'    => $convertId,
                'original_name' => $file->getClientOriginalName(),
                'original_size' => $file->getSize(),
                'pdf_size'      => $result['size'],
                'download_url'  => url("/api/v1/word/to-pdf/download/{$convertId}"),
            ], 'File converted to PDF successfully.');
        } catch (\Exception $e) {
            @unlink($fullPath);

            return ApiResponse::error('Conversion failed. Please try again.');
        }
    }

    public function download(string $convertId): BinaryFileResponse|JsonResponse
    {
        $data = cache()->get("word-to-pdf:{$convertId}");

        if (!$data) {
            return ApiResponse::notFound('File not found or has expired.');
        }

        $filePath = storage_path('app/private/' . $data['path']);

        if (!file_exists($filePath)) {
            return ApiResponse::notFound('File has expired and been deleted.');
        }

        $downloadName = $data['original_name'] ?? 'document.pdf';

        return response()->download($filePath, $downloadName, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
