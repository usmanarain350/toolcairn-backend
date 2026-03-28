<?php

namespace App\Services;

use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use RuntimeException;

class ImageCompressionService
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    public function compress(string $inputPath, int $quality, string $format): array
    {
        if (!file_exists($inputPath)) {
            throw new RuntimeException('Input file not found.');
        }

        $outputDir = storage_path('app/private/compressed/images');

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $outputFilename = Str::uuid() . '.' . $format;
        $outputPath = $outputDir . '/' . $outputFilename;

        $image = $this->manager->decodePath($inputPath);

        $encoded = match ($format) {
            'jpg', 'jpeg' => $image->encode(new JpegEncoder(quality: $quality)),
            'png'         => $image->encode(new PngEncoder()),
            'webp'        => $image->encode(new WebpEncoder(quality: $quality)),
            default       => throw new RuntimeException("Unsupported format: {$format}"),
        };

        file_put_contents($outputPath, $encoded);

        if (!file_exists($outputPath)) {
            throw new RuntimeException('Compressed image was not created.');
        }

        return [
            'path' => 'compressed/images/' . $outputFilename,
            'size' => filesize($outputPath),
        ];
    }
}
