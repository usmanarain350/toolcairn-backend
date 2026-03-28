<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class PdfSplitService
{
    public function getPageCount(string $inputPath): int
    {
        if (!file_exists($inputPath)) {
            throw new RuntimeException("Input file not found: {$inputPath}");
        }

        $command = sprintf(
            'gs -q -dNOSAFER -dNODISPLAY -c %s 2>&1',
            escapeshellarg("({$inputPath}) (r) file runpdfbegin pdfpagecount = quit"),
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('Failed to get page count: ' . implode("\n", $output));
        }

        $pageCount = (int) trim(implode("\n", $output));

        if ($pageCount < 1) {
            throw new RuntimeException('Could not determine page count from PDF.');
        }

        return $pageCount;
    }

    public function splitAll(string $inputPath): array
    {
        if (!file_exists($inputPath)) {
            throw new RuntimeException("Input file not found: {$inputPath}");
        }

        $pageCount = $this->getPageCount($inputPath);

        $uuid = Str::uuid()->toString();
        $outputDir = storage_path('app/private/split/' . $uuid);

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $pageFiles = [];

        for ($n = 1; $n <= $pageCount; $n++) {
            $pageFile = $outputDir . '/page_' . $n . '.pdf';

            $command = sprintf(
                'gs -dBATCH -dNOPAUSE -dQUIET -sDEVICE=pdfwrite -dFirstPage=%d -dLastPage=%d -sOutputFile=%s %s 2>&1',
                $n,
                $n,
                escapeshellarg($pageFile),
                escapeshellarg($inputPath),
            );

            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                throw new RuntimeException("Failed to split page {$n}: " . implode("\n", $output));
            }

            if (!file_exists($pageFile)) {
                throw new RuntimeException("Page {$n} PDF was not created.");
            }

            $pageFiles[] = $pageFile;
        }

        $zipPath = $outputDir . '/all.zip';
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
            throw new RuntimeException('Failed to create ZIP archive.');
        }

        foreach ($pageFiles as $pageFile) {
            $zip->addFile($pageFile, basename($pageFile));
        }

        $zip->close();

        foreach ($pageFiles as $pageFile) {
            @unlink($pageFile);
        }

        if (!file_exists($zipPath)) {
            throw new RuntimeException('ZIP archive was not created.');
        }

        return [
            'path' => 'split/' . $uuid . '/all.zip',
            'size' => filesize($zipPath),
        ];
    }

    public function extractRange(string $inputPath, int $fromPage, int $toPage): array
    {
        if (!file_exists($inputPath)) {
            throw new RuntimeException("Input file not found: {$inputPath}");
        }

        $uuid = Str::uuid()->toString();
        $outputDir = storage_path('app/private/split/' . $uuid);

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $outputFilename = "pages_{$fromPage}_{$toPage}.pdf";
        $outputPath = $outputDir . '/' . $outputFilename;

        $command = sprintf(
            'gs -dBATCH -dNOPAUSE -dQUIET -sDEVICE=pdfwrite -dFirstPage=%d -dLastPage=%d -sOutputFile=%s %s 2>&1',
            $fromPage,
            $toPage,
            escapeshellarg($outputPath),
            escapeshellarg($inputPath),
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('Failed to extract page range: ' . implode("\n", $output));
        }

        if (!file_exists($outputPath)) {
            throw new RuntimeException('Extracted PDF was not created.');
        }

        return [
            'path' => 'split/' . $uuid . '/' . $outputFilename,
            'size' => filesize($outputPath),
        ];
    }
}
