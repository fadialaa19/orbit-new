<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * نقطة واحدة موحّدة لكل رفع صور بالموقع: تصغّر أي صورة أعرض من الحد المسموح
 * (بدون تكبير الصور الأصغر)، وتحوّلها لصيغة WebP المضغوطة، وتخزّنها على
 * الـ public disk. بديل مباشر لـ $file->store()/storeAs() - نفس المخرج
 * (مسار الملف المخزّن).
 */
class ImageOptimizer
{
    public static function store(UploadedFile $file, string $directory, int $maxWidth = 1600, int $quality = 82): string
    {
        $directory = trim($directory, '/');
        $ext = strtolower($file->getClientOriginalExtension());

        // SVG (فيكتور) والـ GIF المتحرك ما بينفع نعالجهم بمكتبة رسترة عادية
        // بدون ما نخسر الحركة أو نكسر الملف - بترفع كما هي.
        if (in_array($ext, ['svg', 'gif'], true)) {
            $filename = Str::random(20) . '_' . time() . '.' . $ext;
            return $file->storeAs($directory, $filename, 'public');
        }

        $manager = new ImageManager(new Driver());
        $image = $manager->read($file->getRealPath());

        if ($image->width() > $maxWidth) {
            $image->scaleDown(width: $maxWidth);
        }

        $encoded = $image->toWebp($quality);

        $filename = Str::random(20) . '_' . time() . '.webp';
        $path = $directory . '/' . $filename;

        Storage::disk('public')->put($path, (string) $encoded);

        return $path;
    }
}
