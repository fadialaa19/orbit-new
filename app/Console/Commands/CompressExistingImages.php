<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * تمر على كل الصور المرفوعة سابقاً على الـ public disk (قبل ما نضيف
 * ImageOptimizer) وتصغّر أي صورة أعرض من الحد المسموح، بنفس الصيغة والمسار
 * الأصلي بالضبط - عشان ما نحتاج نعدّل أي رابط محفوظ بقاعدة البيانات.
 */
class CompressExistingImages extends Command
{
    protected $signature = 'app:compress-existing-images
        {--max-width=1600 : أقصى عرض مسموح بالبكسل قبل ما تتصغّر الصورة}
        {--quality=82 : جودة الحفظ (0-100)}
        {--dry-run : اعرض بس شو رح يصير بدون ما تعدّل أي ملف فعلياً}';

    protected $description = 'يصغّر أي صورة مرفوعة سابقاً أعرض من الحد المسموح، بدون تغيير مسارها';

    public function handle(): int
    {
        $maxWidth = (int) $this->option('max-width');
        $quality = (int) $this->option('quality');
        $dryRun = (bool) $this->option('dry-run');

        $manager = new ImageManager(new Driver());
        $disk = Storage::disk('public');

        $extensions = ['jpg', 'jpeg', 'png', 'webp', 'bmp'];
        $files = collect($disk->allFiles())
            ->filter(fn ($path) => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true));

        $this->info("لقيت {$files->count()} صورة، عم أفحصها...");

        $processed = 0;
        $skipped = 0;
        $failed = 0;
        $bytesBefore = 0;
        $bytesAfter = 0;

        foreach ($files as $path) {
            try {
                $original = $disk->get($path);
                $originalSize = strlen($original);

                $image = $manager->read($original);

                if ($image->width() <= $maxWidth) {
                    $skipped++;
                    continue;
                }

                $image->scaleDown(width: $maxWidth);

                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $encoded = match ($ext) {
                    'png' => (string) $image->toPng(),
                    'webp' => (string) $image->toWebp($quality),
                    'bmp' => (string) $image->toBmp(),
                    default => (string) $image->toJpeg($quality),
                };

                $newSize = strlen($encoded);

                if ($dryRun) {
                    $this->line("  [dry-run] {$path}: " . round($originalSize / 1024) . 'KB -> ' . round($newSize / 1024) . 'KB');
                } else {
                    $disk->put($path, $encoded);
                }

                $bytesBefore += $originalSize;
                $bytesAfter += $newSize;
                $processed++;
            } catch (\Throwable $e) {
                $failed++;
                $this->warn("  فشل: {$path} - {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("خلصت: {$processed} انضغطت، {$skipped} كانت أصلاً بمقاس مناسب، {$failed} فشلت.");
        if ($processed > 0) {
            $savedMb = round(($bytesBefore - $bytesAfter) / 1024 / 1024, 2);
            $this->info("توفير المساحة: {$savedMb} MB" . ($dryRun ? ' (تقديري - dry-run، ما تعدّل شي فعلياً)' : ''));
        }

        return self::SUCCESS;
    }
}
