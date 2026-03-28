<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;

class PdfSplitTest extends TestCase
{
    private string $testPdf;
    private string $testMultipagePdf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testPdf = __DIR__ . '/../test_single.pdf';
        $this->testMultipagePdf = __DIR__ . '/../test_multipage.pdf';
    }

    public function test_upload_returns_file_id_and_page_count(): void
    {
        $file = new UploadedFile($this->testMultipagePdf, 'multipage.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/split/upload', ['file' => $file]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['file_id', 'original_name', 'original_size', 'page_count'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertEquals(3, $response->json('data.page_count'));
        $this->assertNotEmpty($response->json('data.file_id'));
    }

    public function test_upload_rejects_non_pdf(): void
    {
        $file = UploadedFile::fake()->create('image.jpg', 100, 'image/jpeg');

        $response = $this->postJson('/api/v1/pdf/split/upload', ['file' => $file]);

        $response->assertStatus(422);
    }

    public function test_split_all_returns_zip(): void
    {
        $file = new UploadedFile($this->testMultipagePdf, 'multipage.pdf', 'application/pdf', null, true);
        $upload = $this->postJson('/api/v1/pdf/split/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        $response = $this->postJson('/api/v1/pdf/split', [
            'file_id' => $fileId,
            'mode' => 'all',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['split_id', 'page_count', 'type', 'size', 'download_url'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertEquals('zip', $response->json('data.type'));
        $this->assertEquals(3, $response->json('data.page_count'));
        $this->assertGreaterThan(0, $response->json('data.size'));
    }

    public function test_split_range_returns_pdf(): void
    {
        $file = new UploadedFile($this->testMultipagePdf, 'multipage.pdf', 'application/pdf', null, true);
        $upload = $this->postJson('/api/v1/pdf/split/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        $response = $this->postJson('/api/v1/pdf/split', [
            'file_id' => $fileId,
            'mode' => 'range',
            'from_page' => 1,
            'to_page' => 2,
        ]);

        $response->assertStatus(200);
        $this->assertEquals('pdf', $response->json('data.type'));
        $this->assertGreaterThan(0, $response->json('data.size'));
    }

    public function test_split_range_rejects_invalid_range(): void
    {
        $file = new UploadedFile($this->testMultipagePdf, 'multipage.pdf', 'application/pdf', null, true);
        $upload = $this->postJson('/api/v1/pdf/split/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        // from > to
        $response = $this->postJson('/api/v1/pdf/split', [
            'file_id' => $fileId,
            'mode' => 'range',
            'from_page' => 3,
            'to_page' => 1,
        ]);

        $response->assertStatus(422);
    }

    public function test_split_range_rejects_out_of_bounds_page(): void
    {
        $file = new UploadedFile($this->testMultipagePdf, 'multipage.pdf', 'application/pdf', null, true);
        $upload = $this->postJson('/api/v1/pdf/split/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        $response = $this->postJson('/api/v1/pdf/split', [
            'file_id' => $fileId,
            'mode' => 'range',
            'from_page' => 1,
            'to_page' => 99,
        ]);

        $response->assertStatus(422);
    }

    public function test_download_zip_returns_zip_file(): void
    {
        $file = new UploadedFile($this->testMultipagePdf, 'multipage.pdf', 'application/pdf', null, true);
        $upload = $this->postJson('/api/v1/pdf/split/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        $split = $this->postJson('/api/v1/pdf/split', ['file_id' => $fileId, 'mode' => 'all']);
        $splitId = $split->json('data.split_id');

        $response = $this->get("/api/v1/pdf/split/download/{$splitId}");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/zip');
    }

    public function test_download_range_returns_pdf(): void
    {
        $file = new UploadedFile($this->testMultipagePdf, 'multipage.pdf', 'application/pdf', null, true);
        $upload = $this->postJson('/api/v1/pdf/split/upload', ['file' => $file]);
        $fileId = $upload->json('data.file_id');

        $split = $this->postJson('/api/v1/pdf/split', [
            'file_id' => $fileId,
            'mode' => 'range',
            'from_page' => 1,
            'to_page' => 2,
        ]);
        $splitId = $split->json('data.split_id');

        $response = $this->get("/api/v1/pdf/split/download/{$splitId}");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_download_returns_404_for_unknown_id(): void
    {
        $response = $this->get('/api/v1/pdf/split/download/nonexistent-id');

        $response->assertStatus(404);
    }
}
