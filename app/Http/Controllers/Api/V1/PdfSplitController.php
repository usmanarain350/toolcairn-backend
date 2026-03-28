<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\PdfSplitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfSplitController extends Controller
{
    public function __construct(
        private PdfSplitService $splitService,
    ) {}

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:51200',
        ]);

        $file = $request->file('file');
        $fileId = Str::uuid()->toString();
        $file->storeAs('uploads/pdf-split', $fileId . '.pdf');
        $storedPath = storage_path('app/private/uploads/pdf-split/' . $fileId . '.pdf');

        try {
            $pageCount = $this->splitService->getPageCount($storedPath);

            cache()->put("upload:{$fileId}", [
                'path' => $storedPath,
                'original_name' => $file->getClientOriginalName(),
            ], now()->addHour());

            return ApiResponse::success([
                'file_id' => $fileId,
                'original_name' => $file->getClientOriginalName(),
                'original_size' => $file->getSize(),
                'page_count' => $pageCount,
            ], 'PDF uploaded successfully.');
        } catch (\Exception $e) {
            @unlink($storedPath);

            return ApiResponse::error('Failed to process PDF. Please try again.');
        }
    }

    public function split(Request $request): JsonResponse
    {
        $request->validate([
            'file_id' => 'required|string',
            'mode' => 'required|in:all,range',
            'from_page' => 'required_if:mode,range|integer|min:1',
            'to_page' => 'required_if:mode,range|integer|min:1',
        ]);

        $fileId = $request->input('file_id');
        $uploadData = cache()->get("upload:{$fileId}");

        if (!$uploadData) {
            return ApiResponse::notFound('Uploaded file not found or has expired.');
        }

        $inputPath = $uploadData['path'];

        if (!file_exists($inputPath)) {
            return ApiResponse::notFound('Uploaded file has expired and been deleted.');
        }

        $mode = $request->input('mode');

        try {
            $pageCount = $this->splitService->getPageCount($inputPath);

            if ($mode === 'range') {
                $fromPage = (int) $request->input('from_page');
                $toPage = (int) $request->input('to_page');

                if ($fromPage > $toPage) {
                    return ApiResponse::validation(['from_page' => ['"From page" must be less than or equal to "To page".']]);
                }

                if ($toPage > $pageCount) {
                    return ApiResponse::validation(['to_page' => ["\"To page\" cannot exceed the total page count ({$pageCount}).'"]]);
                }

                $result = $this->splitService->extractRange($inputPath, $fromPage, $toPage);
                $type = 'pdf';
            } else {
                $result = $this->splitService->splitAll($inputPath);
                $type = 'zip';
            }

            $splitId = Str::uuid()->toString();
            cache()->put("split:{$splitId}", [
                'path' => $result['path'],
                'type' => $type,
                'original_name' => $uploadData['original_name'],
            ], now()->addHour());

            return ApiResponse::success([
                'split_id' => $splitId,
                'page_count' => $pageCount,
                'type' => $type,
                'size' => $result['size'],
                'download_url' => url("/api/v1/pdf/split/download/{$splitId}"),
            ], 'PDF split successfully.');
        } catch (\Exception $e) {
            return ApiResponse::error('Split failed. Please try again.');
        }
    }

    public function download(string $splitId): BinaryFileResponse|JsonResponse
    {
        $data = cache()->get("split:{$splitId}");

        if (!$data) {
            return ApiResponse::notFound('File not found or has expired.');
        }

        $filePath = storage_path('app/private/' . $data['path']);

        if (!file_exists($filePath)) {
            return ApiResponse::notFound('File has expired and been deleted.');
        }

        $contentType = $data['type'] === 'zip' ? 'application/zip' : 'application/pdf';
        $extension = $data['type'] === 'zip' ? 'zip' : 'pdf';
        $baseName = pathinfo($data['original_name'], PATHINFO_FILENAME);
        $downloadName = $data['type'] === 'zip'
            ? $baseName . '_split.zip'
            : $baseName . '_extracted.' . $extension;

        return response()->download($filePath, $downloadName, [
            'Content-Type' => $contentType,
        ]);
    }
}
