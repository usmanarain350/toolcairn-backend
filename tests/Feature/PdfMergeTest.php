<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;

class PdfMergeTest extends TestCase
{
    private string $testPdf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testPdf = __DIR__ . '/../test_single.pdf';
    }

    public function test_merge_two_pdfs_returns_merged_file(): void
    {
        $file1 = new UploadedFile($this->testPdf, 'file1.pdf', 'application/pdf', null, true);
        $file2 = new UploadedFile($this->testPdf, 'file2.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/merge', [
            'files' => [$file1, $file2],
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['merge_id', 'file_count', 'total_input_size', 'merged_size', 'download_url'],
            ]);

        $this->assertFalse($response->json('error'));
        $this->assertEquals(2, $response->json('data.file_count'));
        $this->assertGreaterThan(0, $response->json('data.merged_size'));
        $this->assertNotEmpty($response->json('data.merge_id'));
    }

    public function test_merge_three_pdfs(): void
    {
        $files = [];
        for ($i = 0; $i < 3; $i++) {
            $files[] = new UploadedFile($this->testPdf, "file{$i}.pdf", 'application/pdf', null, true);
        }

        $response = $this->postJson('/api/v1/pdf/merge', ['files' => $files]);

        $response->assertStatus(200);
        $this->assertEquals(3, $response->json('data.file_count'));
    }

    public function test_merge_rejects_single_file(): void
    {
        $file = new UploadedFile($this->testPdf, 'file.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/pdf/merge', ['files' => [$file]]);

        $response->assertStatus(422);
    }

    public function test_merge_rejects_non_pdf(): void
    {
        $pdf = new UploadedFile($this->testPdf, 'file.pdf', 'application/pdf', null, true);
        $txt = UploadedFile::fake()->create('doc.txt', 10, 'text/plain');

        $response = $this->postJson('/api/v1/pdf/merge', ['files' => [$pdf, $txt]]);

        $response->assertStatus(422);
    }

    public function test_download_merged_pdf(): void
    {
        $file1 = new UploadedFile($this->testPdf, 'file1.pdf', 'application/pdf', null, true);
        $file2 = new UploadedFile($this->testPdf, 'file2.pdf', 'application/pdf', null, true);

        $merge = $this->postJson('/api/v1/pdf/merge', ['files' => [$file1, $file2]]);
        $mergeId = $merge->json('data.merge_id');

        $response = $this->get("/api/v1/pdf/merge/download/{$mergeId}");

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_download_returns_404_for_unknown_id(): void
    {
        $response = $this->get('/api/v1/pdf/merge/download/nonexistent-id');

        $response->assertStatus(404);
    }
}
