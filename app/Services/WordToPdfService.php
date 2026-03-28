<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;

class WordToPdfService
{
    private string $soffice;

    public function __construct()
    {
        $this->soffice = config('services.libreoffice.binary', '/usr/bin/soffice');
    }

    public function convert(string $inputPath): array
    {
        if (!file_exists($inputPath)) {
            throw new RuntimeException("Input file not found: {$inputPath}");
        }

        $outputDir = storage_path('app/private/converted/word-to-pdf');

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        // LibreOffice outputs the PDF with the same basename as the input file
        $inputBasename = pathinfo($inputPath, PATHINFO_FILENAME);
        $expectedOutput = $outputDir . '/' . $inputBasename . '.pdf';

        $command = sprintf(
            '%s --headless --convert-to pdf --outdir %s %s 2>&1',
            escapeshellarg($this->soffice),
            escapeshellarg($outputDir),
            escapeshellarg($inputPath)
        );

        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException('LibreOffice conversion failed: ' . implode("\n", $output));
        }

        if (!file_exists($expectedOutput)) {
            throw new RuntimeException('Converted PDF was not created.');
        }

        // Rename to a UUID so filenames don't leak original names
        $finalFilename = Str::uuid() . '.pdf';
        $finalPath = $outputDir . '/' . $finalFilename;
        rename($expectedOutput, $finalPath);

        return [
            'path' => 'converted/word-to-pdf/' . $finalFilename,
            'size' => filesize($finalPath),
        ];
    }
}
