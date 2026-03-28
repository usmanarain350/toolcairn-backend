<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImageJob extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'file_id',
        'original_name',
        'original_size',
        'compressed_size',
        'quality',
        'format',
        'status',
        'upload_path',
        'compressed_path',
        'ip_address',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'original_size' => 'integer',
            'compressed_size' => 'integer',
            'quality' => 'integer',
        ];
    }
}
