<?php

namespace App\Jobs;

use App\Models\ImageJob;
use App\Models\PdfJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteExpiredFiles implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $count = 0;

        // Clean expired PDF jobs
        $count += $this->cleanExpiredJobs(PdfJob::class);

        // Clean expired Image jobs
        $count += $this->cleanExpiredJobs(ImageJob::class);

        // Clean expired merge/convert cache entries and temp directories
        $this->cleanTempDirectories();

        Log::info("Deleted {$count} expired jobs.");
    }

    private function cleanExpiredJobs(string $model): int
    {
        $count = 0;
        $expiredJobs = $model::where('expires_at', '<', now())
            ->whereNull('deleted_at')
            ->get();

        foreach ($expiredJobs as $job) {
            if ($job->upload_path && Storage::disk('local')->exists($job->upload_path)) {
                Storage::disk('local')->delete($job->upload_path);
            }

            if ($job->compressed_path && Storage::disk('local')->exists($job->compressed_path)) {
                Storage::disk('local')->delete($job->compressed_path);
            }

            $job->delete();
            $count++;
        }

        return $count;
    }

    private function cleanTempDirectories(): void
    {
        $dirs = [
            storage_path('app/private/uploads/pdf-merge'),
            storage_path('app/private/merged/pdf'),
            storage_path('app/private/uploads/pdf-to-image'),
            storage_path('app/private/converted/pdf-to-image'),
        ];

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) continue;

            foreach (File::files($dir) as $file) {
                if ($file->getMTime() < now()->subHour()->timestamp) {
                    @unlink($file->getPathname());
                }
            }

            // Clean subdirectories (pdf-to-image output folders)
            foreach (File::directories($dir) as $subDir) {
                if (File::lastModified($subDir) < now()->subHour()->timestamp) {
                    File::deleteDirectory($subDir);
                }
            }
        }
    }
}
