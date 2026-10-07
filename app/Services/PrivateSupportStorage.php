<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class PrivateSupportStorage
{
    public static function disk()
    {
        // Reuse persistent object storage credentials when available, with a
        // separate prefix and private ACL. Local development uses private disk.
        if (! config('filesystems.disks.support_private')) {
            $configuration = config('filesystems.disks.public.driver') === 's3' && filled(config('filesystems.disks.public.bucket'))
                ? array_replace(config('filesystems.disks.public'), ['visibility' => 'private', 'url' => null, 'throw' => true])
                : array_replace(config('filesystems.disks.local'), ['visibility' => 'private', 'serve' => false, 'throw' => true]);
            config(['filesystems.disks.support_private' => $configuration]);
        }
        $disk = Storage::disk('support_private');

        // A bucket's public policy can override per-object ACLs. Encrypt every
        // private object; authorized downloads restore the exact original bytes.
        return config('filesystems.disks.support_private.driver') === 's3' ? new EncryptedObjectStorage($disk) : $disk;
    }
}
