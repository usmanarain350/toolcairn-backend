<?php

namespace App\Services;

use RuntimeException;
use Illuminate\Support\Str;

class PdfCompressionService
{
    private const PRESETS = [
        'low' => '/screen',
        'medium' => '/ebook',
        'high' => '/printer',
    ];

    public function compress(string $inputPath, string $level): array
    {
        if (!file_exists($inputPath)) {
            throw new RuntimeException('Input file not found.');
        }

        $preset = self::PRESETS[$level] ?? self::PRESETS['medium'];
        $outputDir = storage_path('app/private/compressed/pdf');

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $outputFilename = Str::uuid() . '.pdf';
        $outputPath = $outputDir . '/' . $outputFilename;

        $command = sprintf(
            'gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=%s -dNOPAUSE -dQUIET -dBATCH -sOutputFile=%s %s 2>&1',
            escapeshellarg($preset),
            escapeshellarg($outputPath),
            escapeshellarg($inputPath),
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('Ghostscript compression failed: ' . implode("\n", $output));
        }

        if (!file_exists($outputPath)) {
            throw new RuntimeException('Compressed file was not created.');
        }

        return [
            'path' => 'compressed/pdf/' . $outputFilename,
            'size' => filesize($outputPath),
        ];
    }
}
