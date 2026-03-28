<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;

class PdfProtectTest extends TestCase
{
    private string $testPdf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testPdf = __DIR__ . '/../test_single.pdf';
    }

    public function test_protect_returns_protect_id_and_sizes(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/protect', [
            'file'     => $file,
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['protect_id', 'original_size', 'protected_size', 'download_url'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertNotEmpty($response->json('data.protect_id'));
        $this->assertGreaterThan(0, $response->json('data.protected_size'));
    }

    public function test_protect_rejects_non_pdf(): void
    {
        $file = UploadedFile::fake()->create('doc.txt', 10, 'text/plain');

        $response = $this->postJson('/api/v1/pdf/protect', [
            'file'     => $file,
            'password' => 'secret123',
        ]);

        $response->assertStatus(422);
    }

    public function test_protect_rejects_short_password(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/protect', [
            'file'     => $file,
            'password' => 'abc',
        ]);

        $response->assertStatus(422);
    }

    public function test_protect_rejects_missing_password(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/protect', [
            'file' => $file,
        ]);

        $response->assertStatus(422);
    }

    public function test_download_returns_pdf(): void
    {
        $file = new UploadedFile($this->testPdf, 'test.pdf', 'application/pdf', null, true);

        $protect = $this->postJson('/api/v1/pdf/protect', [
            'file'     => $file,
            'password' => 'secret123',
        ]);

        $protectId = $protect->json('data.protect_id');
        $response = $this->get("/api/v1/pdf/protect/download/{$protectId}");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_download_returns_404_for_unknown_id(): void
    {
        $response = $this->get('/api/v1/pdf/protect/download/nonexistent-id');

        $response->assertStatus(404);
    }
}
