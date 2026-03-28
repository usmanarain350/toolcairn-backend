<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;

class WordToPdfTest extends TestCase
{
    private string $testDoc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testDoc = __DIR__ . '/../test_document.docx';
    }

    public function test_convert_docx_to_pdf(): void
    {
        $file = new UploadedFile($this->testDoc, 'test.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        $response = $this->postJson('/api/v1/word/to-pdf', [
            'file' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['convert_id', 'original_name', 'original_size', 'pdf_size', 'download_url'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertGreaterThan(0, $response->json('data.pdf_size'));
    }

    public function test_convert_rejects_missing_file(): void
    {
        $response = $this->postJson('/api/v1/word/to-pdf', []);

        $response->assertStatus(422);
    }

    public function test_convert_rejects_non_document_file(): void
    {
        $file = UploadedFile::fake()->create('image.jpg', 100, 'image/jpeg');

        $response = $this->postJson('/api/v1/word/to-pdf', ['file' => $file]);

        $response->assertStatus(422);
    }

    public function test_convert_rejects_oversized_file(): void
    {
        $file = UploadedFile::fake()->create('big.docx', 25000, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $response = $this->postJson('/api/v1/word/to-pdf', ['file' => $file]);

        $response->assertStatus(422);
    }

    public function test_download_returns_pdf(): void
    {
        $file = new UploadedFile($this->testDoc, 'test.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        $convert = $this->postJson('/api/v1/word/to-pdf', ['file' => $file]);
        $convertId = $convert->json('data.convert_id');

        $response = $this->get("/api/v1/word/to-pdf/download/{$convertId}");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_download_returns_404_for_unknown_id(): void
    {
        $response = $this->get('/api/v1/word/to-pdf/download/nonexistent-id');

        $response->assertStatus(404);
    }
}
