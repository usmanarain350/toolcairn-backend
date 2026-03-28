<?php

namespace App\Jobs;

use App\Models\PdfJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteExpiredFiles implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $expiredJobs = PdfJob::where('expires_at', '<', now())
            ->whereNull('deleted_at')
            ->get();

        $count = 0;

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

        Log::info("Deleted {$count} expired PDF jobs.");
    }
}
