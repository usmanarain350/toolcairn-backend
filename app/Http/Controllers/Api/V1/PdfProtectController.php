<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\PdfProtectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfProtectController extends Controller
{
    public function __construct(
        private PdfProtectService $protectService,
    ) {}

    public function protect(Request $request): JsonResponse
    {
        $request->validate([
            'file'     => 'required|file|mimes:pdf|max:51200',
            'password' => 'required|string|min:4|max:128',
        ]);

        $file = $request->file('file');
        $fileId = Str::uuid()->toString();
        $path = $file->storeAs('uploads/pdf-protect', $fileId . '.pdf');

        try {
            $result = $this->protectService->protect(
                storage_path('app/private/' . $path),
                $request->input('password'),
            );

            $protectId = Str::uuid()->toString();
            cache()->put("protect:{$protectId}", [
                'path'          => $result['path'],
                'input_path'    => storage_path('app/private/' . $path),
                'original_name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            ], now()->addHour());

            return ApiResponse::success([
                'protect_id'    => $protectId,
                'original_size' => $file->getSize(),
                'protected_size' => $result['size'],
                'download_url'  => url("/api/v1/pdf/protect/download/{$protectId}"),
            ], 'PDF protected successfully.');
        } catch (\Exception $e) {
            @unlink(storage_path('app/private/' . $path));

            return ApiResponse::error('Protection failed. Please try again.');
        }
    }

    public function download(string $protectId): BinaryFileResponse|JsonResponse
    {
        $data = cache()->get("protect:{$protectId}");

        if (!$data) {
            return ApiResponse::notFound('File not found or has expired.');
        }

        $filePath = storage_path('app/private/' . $data['path']);

        if (!file_exists($filePath)) {
            return ApiResponse::notFound('File has expired and been deleted.');
        }

        return response()->download($filePath, $data['original_name'] . '-protected.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
