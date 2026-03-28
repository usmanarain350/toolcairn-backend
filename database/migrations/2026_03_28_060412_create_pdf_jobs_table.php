<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pdf_jobs', function (Blueprint $table) {
            $table->id();
            $table->uuid('file_id')->unique();
            $table->string('original_name');
            $table->unsignedBigInteger('original_size');
            $table->unsignedBigInteger('compressed_size')->nullable();
            $table->enum('compression_level', ['low', 'medium', 'high'])->default('medium');
            $table->enum('status', ['uploaded', 'processing', 'done', 'failed'])->default('uploaded');
            $table->string('upload_path', 500);
            $table->string('compressed_path', 500)->nullable();
            $table->string('ip_address', 45);
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pdf_jobs');
    }
};
