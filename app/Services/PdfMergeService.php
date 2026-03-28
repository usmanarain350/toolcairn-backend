<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;

class PdfMergeService
{
    public function merge(array $inputPaths): array
    {
        foreach ($inputPaths as $path) {
            if (!file_exists($path)) {
                throw new RuntimeException("Input file not found: {$path}");
            }
        }

        $outputDir = storage_path('app/private/merged/pdf');

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $outputFilename = Str::uuid() . '.pdf';
        $outputPath = $outputDir . '/' . $outputFilename;

        $escapedInputs = implode(' ', array_map('escapeshellarg', $inputPaths));

        $command = sprintf(
            'gs -dBATCH -dNOPAUSE -dQUIET -sDEVICE=pdfwrite -sOutputFile=%s %s 2>&1',
            escapeshellarg($outputPath),
            $escapedInputs,
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('PDF merge failed: ' . implode("\n", $output));
        }

        if (!file_exists($outputPath)) {
            throw new RuntimeException('Merged PDF was not created.');
        }

        return [
            'path' => 'merged/pdf/' . $outputFilename,
            'size' => filesize($outputPath),
        ];
    }
}
