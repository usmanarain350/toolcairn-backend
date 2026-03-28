<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;

class PdfToImageTest extends TestCase
{
    private string $testPdf;
    private string $testMultipagePdf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testPdf = __DIR__ . '/../test_single.pdf';
        $this->testMultipagePdf = __DIR__ . '/../test_multipage.pdf';
    }

    public function test_convert_single_page_pdf_to_jpg(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/to-image', [
            'file' => $file,
            'format' => 'jpg',
            'dpi' => 72,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['convert_id', 'page_count', 'type', 'size', 'download_url'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertEquals(1, $response->json('data.page_count'));
        $this->assertEquals('single', $response->json('data.type'));
        $this->assertGreaterThan(0, $response->json('data.size'));
    }

    public function test_convert_multipage_pdf_returns_zip(): void
    {
        $file = new UploadedFile($this->testMultipagePdf, 'multipage.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/to-image', [
            'file' => $file,
            'format' => 'jpg',
            'dpi' => 72,
        ]);

        $response->assertStatus(200);
        $this->assertEquals(3, $response->json('data.page_count'));
        $this->assertEquals('zip', $response->json('data.type'));
        $this->assertGreaterThan(0, $response->json('data.size'));
    }

    public function test_convert_to_png_format(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/to-image', [
            'file' => $file,
            'format' => 'png',
            'dpi' => 72,
        ]);

        $response->assertStatus(200);
        $this->assertFalse($response->json('error'));
    }

    public function test_convert_rejects_invalid_format(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/to-image', [
            'file' => $file,
            'format' => 'bmp',
            'dpi' => 72,
        ]);

        $response->assertStatus(422);
    }

    public function test_download_single_image(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);

        $convert = $this->postJson('/api/v1/pdf/to-image', [
            'file' => $file,
            'format' => 'jpg',
            'dpi' => 72,
        ]);

        $convertId = $convert->json('data.convert_id');
        $response = $this->get("/api/v1/pdf/to-image/download/{$convertId}");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_download_multipage_returns_zip(): void
    {
        $file = new UploadedFile($this->testMultipagePdf, 'multipage.pdf', 'application/pdf', null, true);

        $convert = $this->postJson('/api/v1/pdf/to-image', [
            'file' => $file,
            'format' => 'jpg',
            'dpi' => 72,
        ]);

        $convertId = $convert->json('data.convert_id');
        $response = $this->get("/api/v1/pdf/to-image/download/{$convertId}");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/zip');
    }

    public function test_download_returns_404_for_unknown_id(): void
    {
        $response = $this->get('/api/v1/pdf/to-image/download/nonexistent-id');

        $response->assertStatus(404);
    }
}
