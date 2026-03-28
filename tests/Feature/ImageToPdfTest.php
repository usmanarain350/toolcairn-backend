<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;

class ImageToPdfTest extends TestCase
{
    private string $testImage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testImage = __DIR__ . '/../test_image.jpg';
    }

    public function test_convert_single_image_to_pdf(): void
    {
        $file = new UploadedFile($this->testImage, 'test.jpg', 'image/jpeg', null, true);

        $response = $this->postJson('/api/v1/image/to-pdf', [
            'files' => [$file],
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['convert_id', 'image_count', 'total_input_size', 'pdf_size', 'download_url'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertEquals(1, $response->json('data.image_count'));
        $this->assertGreaterThan(0, $response->json('data.pdf_size'));
    }

    public function test_convert_multiple_images_to_pdf(): void
    {
        $files = [
            new UploadedFile($this->testImage, 'img1.jpg', 'image/jpeg', null, true),
            new UploadedFile($this->testImage, 'img2.jpg', 'image/jpeg', null, true),
            new UploadedFile($this->testImage, 'img3.jpg', 'image/jpeg', null, true),
        ];

        $response = $this->postJson('/api/v1/image/to-pdf', ['files' => $files]);

        $response->assertStatus(200);
        $this->assertEquals(3, $response->json('data.image_count'));
        $this->assertGreaterThan(0, $response->json('data.pdf_size'));
    }

    public function test_convert_rejects_no_files(): void
    {
        $response = $this->postJson('/api/v1/image/to-pdf', ['files' => []]);

        $response->assertStatus(422);
    }

    public function test_convert_rejects_pdf_files(): void
    {
        $file = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');

        $response = $this->postJson('/api/v1/image/to-pdf', ['files' => [$file]]);

        $response->assertStatus(422);
    }

    public function test_download_returns_pdf(): void
    {
        $file = new UploadedFile($this->testImage, 'test.jpg', 'image/jpeg', null, true);

        $convert = $this->postJson('/api/v1/image/to-pdf', ['files' => [$file]]);
        $convertId = $convert->json('data.convert_id');

        $response = $this->get("/api/v1/image/to-pdf/download/{$convertId}");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_download_returns_404_for_unknown_id(): void
    {
        $response = $this->get('/api/v1/image/to-pdf/download/nonexistent-id');

        $response->assertStatus(404);
    }
}
