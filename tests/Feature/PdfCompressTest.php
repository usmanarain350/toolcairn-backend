<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;

class PdfCompressTest extends TestCase
{
    private string $testPdf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testPdf = __DIR__ . '/../test_single.pdf';
    }

    public function test_upload_returns_file_id_and_size(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/upload', ['file' => $file]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'error',
                'message',
                'data' => ['file_id', 'original_name', 'original_size'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertNotEmpty($response->json('data.file_id'));
        $this->assertGreaterThan(0, $response->json('data.original_size'));
    }

    public function test_upload_rejects_non_pdf(): void
    {
        $file = UploadedFile::fake()->create('document.txt', 10, 'text/plain');

        $response = $this->postJson('/api/v1/pdf/upload', ['file' => $file]);

        $response->assertStatus(422);
    }

    public function test_compress_returns_compressed_file(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);
        $upload = $this->postJson('/api/v1/pdf/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        $response = $this->postJson('/api/v1/pdf/compress', [
            'file_id' => $fileId,
            'compression_level' => 'medium',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['compressed_file_id', 'compressed_size', 'original_size', 'reduction_percent', 'download_url'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertGreaterThan(0, $response->json('data.compressed_size'));
    }

    public function test_compress_rejects_invalid_level(): void
    {
        $response = $this->postJson('/api/v1/pdf/compress', [
            'file_id' => 'fake-id',
            'compression_level' => 'extreme',
        ]);

        $response->assertStatus(422);
    }

    public function test_download_returns_pdf_file(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);
        $upload = $this->postJson('/api/v1/pdf/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        $compress = $this->postJson('/api/v1/pdf/compress', [
            'file_id' => $fileId,
            'compression_level' => 'low',
        ]);

        $compressedId = $compress->json('data.compressed_file_id');

        $response = $this->get("/api/v1/pdf/download/{$compressedId}");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_download_returns_404_for_unknown_id(): void
    {
        $response = $this->get('/api/v1/pdf/download/nonexistent-id');

        $response->assertStatus(404);
    }
}
