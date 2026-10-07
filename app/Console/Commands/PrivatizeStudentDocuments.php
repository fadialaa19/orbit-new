<?php

namespace App\Console\Commands;

use App\Models\Message;
use App\Models\StudentDocument;
use App\Models\XpRedemptionRequest;
use App\Services\PrivateSupportStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrivatizeStudentDocuments extends Command
{
    protected $signature = 'orbit:privatize-student-documents';

    protected $description = 'Copy legacy documents into private storage, verify bytes, then remove public originals';

    public function handle(): int
    {
        $failed = 0;
        foreach ([StudentDocument::query(), Message::where('messageable_type', XpRedemptionRequest::class)] as $documents) {
            (clone $documents)->whereNotNull('legacy_public_path')->chunkById(100, function ($rows) use (&$failed) {
                foreach ($rows as $document) {
                    try {
                        $source = Storage::disk('public');
                        if ($source->exists($document->legacy_public_path) && ! $source->delete($document->legacy_public_path)) {
                            throw new \RuntimeException('Public cleanup failed');
                        }
                        $document->forceFill(['legacy_public_path' => null])->save();
                    } catch (\Throwable $e) {
                        $failed++;
                        $this->error('Cleanup pending for document '.$document->id);
                    }
                }
            });
            (clone $documents)->where('storage_disk', 'public')->orderBy('id')->chunkById(100, function ($rows) use (&$failed) {
                foreach ($rows as $document) {
                    $path = 'private/student-documents/'.Str::uuid().'.'.pathinfo($document->file_path, PATHINFO_EXTENSION);
                    try {
                        $source = Storage::disk('public');
                        $target = PrivateSupportStorage::disk();
                        $stream = $source->readStream($document->file_path);
                        if (! $stream) {
                            throw new \RuntimeException('Source document unavailable');
                        }
                        try {
                            $digest = hash_init('sha256');
                            hash_update_stream($digest, $stream);
                            $expected = hash_final($digest);
                        } finally {
                            fclose($stream);
                        }
                        $stream = $source->readStream($document->file_path);
                        if (! $stream) {
                            throw new \RuntimeException('Source document unavailable');
                        }
                        try {
                            if (! $target->put($path, $stream, ['visibility' => 'private'])) {
                                throw new \RuntimeException('Private copy failed');
                            }
                        } finally {
                            fclose($stream);
                        }
                        $copy = $target->readStream($path);
                        if (! $copy) {
                            throw new \RuntimeException('Private copy unavailable');
                        }
                        try {
                            $digest = hash_init('sha256');
                            hash_update_stream($digest, $copy);
                            $actual = hash_final($digest);
                        } finally {
                            fclose($copy);
                        }
                        if (! hash_equals($expected, $actual)) {
                            throw new \RuntimeException('Private copy checksum differs');
                        }
                        $old = $document->file_path;
                        $document->forceFill(['storage_disk' => 'support_private', 'file_path' => $path, 'legacy_public_path' => $old])->save();
                        if (! $source->delete($old)) {
                            $failed++;
                            $this->error('Public cleanup failed for document '.$document->id);
                        } else {
                            $document->forceFill(['legacy_public_path' => null])->save();
                        }
                    } catch (\Throwable $e) {
                        $failed++;
                        $this->error('Document '.$document->id.': '.$e->getMessage());
                    }
                }
            });

        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
