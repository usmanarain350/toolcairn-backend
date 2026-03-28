<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\PdfToImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfToImageController extends Controller
{
    public function __construct(
        private PdfToImageService $convertService,
    ) {}

    public function convert(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:51200',
            'format' => 'sometimes|in:jpg,png',
            'dpi' => 'sometimes|integer|min:72|max:300',
        ]);

        $file = $request->file('file');
        $fileId = Str::uuid()->toString();
        $path = $file->storeAs('uploads/pdf-to-image', $fileId . '.pdf');

        $format = $request->input('format', 'jpg');
        $dpi = $request->input('dpi', 150);

        try {
            $result = $this->convertService->convert(
                storage_path('app/private/' . $path),
                $dpi,
                $format,
            );

            $convertId = Str::uuid()->toString();
            cache()->put("convert:{$convertId}", [
                'path' => $result['path'],
                'type' => $result['type'],
                'page_count' => $result['page_count'],
                'input_path' => storage_path('app/private/' . $path),
                'original_name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            ], now()->addHour());

            return ApiResponse::success([
                'convert_id' => $convertId,
                'page_count' => $result['page_count'],
                'type' => $result['type'],
                'size' => $result['size'],
                'download_url' => url("/api/v1/pdf/to-image/download/{$convertId}"),
            ], 'PDF converted successfully.');
        } catch (\Exception $e) {
            @unlink(storage_path('app/private/' . $path));

            return ApiResponse::error('Conversion failed. Please try again.');
        }
    }

    public function download(string $convertId): BinaryFileResponse|JsonResponse
    {
        $data = cache()->get("convert:{$convertId}");

        if (!$data) {
            return ApiResponse::notFound('File not found or has expired.');
        }

        $filePath = storage_path('app/private/' . $data['path']);

        if (!file_exists($filePath)) {
            return ApiResponse::notFound('File has expired and been deleted.');
        }

        $ext = $data['type'] === 'zip' ? 'zip' : pathinfo($filePath, PATHINFO_EXTENSION);
        $downloadName = $data['original_name'] . '.' . $ext;

        return response()->download($filePath, $downloadName);
    }
}
