<?php
namespace App\Services;
use Illuminate\Http\UploadedFile;
/** Stores originals. Upload limits belong to the authorized endpoint. */
class ImageOptimizer
{
    public static function store(UploadedFile $file, string $directory, int $maxWidth = 1600, int $quality = 82): string
    {
        return $file->store(trim($directory, '/'), 'public');
    }
}
