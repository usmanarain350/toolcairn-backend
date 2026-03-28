<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class PdfToImageService
{
    public function convert(string $inputPath, int $dpi = 150, string $format = 'jpg'): array
    {
        if (!file_exists($inputPath)) {
            throw new RuntimeException('Input file not found.');
        }

        $jobId = Str::uuid()->toString();
        $outputDir = storage_path("app/private/converted/pdf-to-image/{$jobId}");

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $device = match ($format) {
            'jpg', 'jpeg' => 'jpeg',
            'png' => 'png16m',
            default => 'jpeg',
        };

        $ext = $format === 'jpeg' ? 'jpg' : $format;

        $command = sprintf(
            'gs -dBATCH -dNOPAUSE -dQUIET -sDEVICE=%s -r%d -sOutputFile=%s %s 2>&1',
            escapeshellarg($device),
            $dpi,
            escapeshellarg($outputDir . '/page-%03d.' . $ext),
            escapeshellarg($inputPath),
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('PDF to image conversion failed: ' . implode("\n", $output));
        }

        $images = glob($outputDir . '/*.' . $ext);

        if (empty($images)) {
            throw new RuntimeException('No images were generated.');
        }

        sort($images);

        // If single page, return the image directly
        if (count($images) === 1) {
            return [
                'path' => "converted/pdf-to-image/{$jobId}/page-001.{$ext}",
                'type' => 'single',
                'page_count' => 1,
                'size' => filesize($images[0]),
            ];
        }

        // Multiple pages — create a ZIP
        $zipFilename = $jobId . '.zip';
        $zipPath = storage_path('app/private/converted/pdf-to-image/' . $zipFilename);

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
            throw new RuntimeException('Failed to create ZIP archive.');
        }

        foreach ($images as $image) {
            $zip->addFile($image, basename($image));
        }

        $zip->close();

        return [
            'path' => 'converted/pdf-to-image/' . $zipFilename,
            'type' => 'zip',
            'page_count' => count($images),
            'size' => filesize($zipPath),
        ];
    }
}
