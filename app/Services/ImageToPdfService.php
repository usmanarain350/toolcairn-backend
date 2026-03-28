<?php

namespace App\Services;

use Illuminate\Support\Str;
use Imagick;
use RuntimeException;

class ImageToPdfService
{
    public function convert(array $inputPaths): array
    {
        foreach ($inputPaths as $path) {
            if (!file_exists($path)) {
                throw new RuntimeException("Input file not found: {$path}");
            }
        }

        $outputDir = storage_path('app/private/converted/image-to-pdf');

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $outputFilename = Str::uuid() . '.pdf';
        $outputPath = $outputDir . '/' . $outputFilename;

        $imagick = new Imagick();

        foreach ($inputPaths as $path) {
            $img = new Imagick($path);
            $img->setImageFormat('pdf');
            $imagick->addImage($img);
            $img->destroy();
        }

        if (!$imagick->writeImages($outputPath, true)) {
            throw new RuntimeException('Failed to create PDF from images.');
        }

        $imagick->destroy();

        if (!file_exists($outputPath)) {
            throw new RuntimeException('Output PDF was not created.');
        }

        return [
            'path' => 'converted/image-to-pdf/' . $outputFilename,
            'size' => filesize($outputPath),
        ];
    }
}
