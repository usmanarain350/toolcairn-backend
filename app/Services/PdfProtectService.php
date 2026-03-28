<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;

class PdfProtectService
{
    public function protect(string $inputPath, string $userPassword): array
    {
        if (!file_exists($inputPath)) {
            throw new RuntimeException("Input file not found: {$inputPath}");
        }

        $outputDir = storage_path('app/private/protected/pdf');

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $outputFilename = Str::uuid() . '.pdf';
        $outputPath = $outputDir . '/' . $outputFilename;

        // Owner password is auto-generated so the user can't remove protection trivially
        $ownerPassword = Str::random(32);

        $command = sprintf(
            'gs -dBATCH -dNOPAUSE -dQUIET -sDEVICE=pdfwrite -sOwnerPassword=%s -sUserPassword=%s -dEncryptionR=3 -dKeyLength=128 -dPermissions=-3904 -sOutputFile=%s %s 2>&1',
            escapeshellarg($ownerPassword),
            escapeshellarg($userPassword),
            escapeshellarg($outputPath),
            escapeshellarg($inputPath),
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('PDF protection failed: ' . implode("\n", $output));
        }

        if (!file_exists($outputPath)) {
            throw new RuntimeException('Protected PDF was not created.');
        }

        return [
            'path' => 'protected/pdf/' . $outputFilename,
            'size' => filesize($outputPath),
        ];
    }
}
