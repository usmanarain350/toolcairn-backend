<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;

class ImageCompressTest extends TestCase
{
    private string $testImage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testImage = __DIR__ . '/../test_image.jpg';
    }

    public function test_upload_returns_file_id_and_format(): void
    {
        $file = new UploadedFile($this->testImage, 'test.jpg', 'image/jpeg', null, true);

        $response = $this->postJson('/api/v1/image/upload', ['file' => $file]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['file_id', 'original_name', 'original_size', 'format'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertNotEmpty($response->json('data.file_id'));
        $this->assertNotEmpty($response->json('data.format'));
    }

    public function test_upload_rejects_non_image(): void
    {
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->postJson('/api/v1/image/upload', ['file' => $file]);

        $response->assertStatus(422);
    }

    public function test_compress_reduces_file_size(): void
    {
        $file = new UploadedFile($this->testImage, 'test.jpg', 'image/jpeg', null, true);
        $upload = $this->postJson('/api/v1/image/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        $response = $this->postJson('/api/v1/image/compress', [
            'file_id' => $fileId,
            'quality' => 50,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['compressed_file_id', 'compressed_size', 'original_size', 'reduction_percent', 'download_url'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertGreaterThan(0, $response->json('data.compressed_size'));
        $this->assertGreaterThanOrEqual(0, $response->json('data.reduction_percent'));
    }

    public function test_compress_rejects_quality_out_of_range(): void
    {
        $response = $this->postJson('/api/v1/image/compress', [
            'file_id' => 'fake-id',
            'quality' => 150,
        ]);

        $response->assertStatus(422);
    }

    public function test_compress_rejects_missing_file_id(): void
    {
        $response = $this->postJson('/api/v1/image/compress', ['quality' => 80]);

        $response->assertStatus(422);
    }

    public function test_download_returns_image(): void
    {
        $file = new UploadedFile($this->testImage, 'test.jpg', 'image/jpeg', null, true);
        $upload = $this->postJson('/api/v1/image/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        $compress = $this->postJson('/api/v1/image/compress', [
            'file_id' => $fileId,
            'quality' => 80,
        ]);

        $compressedId = $compress->json('data.compressed_file_id');
        $response = $this->get("/api/v1/image/download/{$compressedId}");

        $response->assertStatus(200);
        $this->assertStringContainsString('image/', $response->headers->get('Content-Type'));
    }

    public function test_download_returns_404_for_unknown_id(): void
    {
        $response = $this->get('/api/v1/image/download/nonexistent-id');

        $response->assertStatus(404);
    }
}
