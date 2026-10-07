<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/** Authenticated chunked encryption protects files even in a publicly readable bucket. */
class EncryptedObjectStorage
{
    private const MAGIC = "ORBIT-PRIVATE-FILE-1\n";

    public function __construct(private FilesystemAdapter $storage) {}

    public function putFile(string $directory, $file, array $options = []): string
    {
        $path = trim($directory, '/').'/'.$file->hashName();
        $input = fopen($file->getRealPath(), 'rb');
        if (! $input) {
            throw new \RuntimeException('Private upload is unavailable');
        }
        try {
            if (! $this->put($path, $input, $options)) {
                throw new \RuntimeException('Private upload failed');
            }
        } finally {
            fclose($input);
        }

        return $path;
    }

    public function put(string $path, $contents, array $options = []): bool
    {
        $owned = ! is_resource($contents);
        $input = $owned ? tmpfile() : $contents;
        $encrypted = tmpfile();
        if (! $input || ! $encrypted) {
            throw new \RuntimeException('Private temporary storage unavailable');
        }
        try {
            if ($owned) {
                $this->write($input, (string) $contents);
                rewind($input);
            }
            $id = (string) Str::uuid();
            $index = 0;
            $hash = hash_init('sha256');
            $this->write($encrypted, self::MAGIC);
            $this->record($encrypted, ['type' => 'manifest', 'id' => $id, 'path' => $path]);
            while (! feof($input)) {
                $bytes = fread($input, 65536);
                if ($bytes === false) {
                    throw new \RuntimeException('Private input read failed');
                }
                if ($bytes === '') {
                    break;
                }
                hash_update($hash, $bytes);
                $this->record($encrypted, ['type' => 'chunk', 'id' => $id, 'index' => $index++, 'data' => base64_encode($bytes)]);
            }
            $this->record($encrypted, ['type' => 'complete', 'id' => $id, 'chunks' => $index, 'sha256' => hash_final($hash)]);
            rewind($encrypted);

            return $this->storage->put($path, $encrypted, array_replace($options, ['visibility' => 'private', 'ContentType' => 'application/octet-stream']));
        } finally {
            fclose($encrypted);
            if ($owned) {
                fclose($input);
            }
        }
    }

    public function readStream(string $path)
    {
        $input = $this->storage->readStream($path);
        $output = tmpfile();
        if (! $input || ! $output) {
            throw new \RuntimeException('Private file unavailable');
        }
        try {
            if (fgets($input, 64) !== self::MAGIC) {
                throw new \RuntimeException('Private file format is invalid');
            }
            $manifest = $this->readRecord($input);
            if (($manifest['type'] ?? null) !== 'manifest' || ($manifest['path'] ?? null) !== $path || empty($manifest['id'])) {
                throw new \RuntimeException('Private file manifest is invalid');
            }
            $hash = hash_init('sha256');
            $index = 0;
            $complete = false;
            while (! feof($input)) {
                $record = $this->readRecord($input);
                if (($record['id'] ?? null) !== $manifest['id']) {
                    throw new \RuntimeException('Private file identity differs');
                }
                if (($record['type'] ?? null) === 'complete') {
                    if (($record['chunks'] ?? null) !== $index || ! hash_equals(hash_final($hash), $record['sha256'] ?? '') || fread($input, 1) !== '') {
                        throw new \RuntimeException('Private file integrity differs');
                    }
                    $complete = true;
                    break;
                }
                if (($record['type'] ?? null) !== 'chunk' || ($record['index'] ?? null) !== $index++) {
                    throw new \RuntimeException('Private file sequence differs');
                }
                $bytes = base64_decode($record['data'] ?? '', true);
                if ($bytes === false || strlen($bytes) > 65536) {
                    throw new \RuntimeException('Private file encoding is invalid');
                }
                hash_update($hash, $bytes);
                $this->write($output, $bytes);
            }
            if (! $complete) {
                throw new \RuntimeException('Private file is incomplete');
            }
            rewind($output);

            return $output;
        } catch (\Throwable $exception) {
            fclose($output);
            throw $exception;
        } finally {
            fclose($input);
        }
    }

    public function get(string $path): string
    {
        $stream = $this->readStream($path);
        try {
            return stream_get_contents($stream);
        } finally {
            fclose($stream);
        }
    }

    public function exists(string $path): bool
    {
        return $this->storage->exists($path);
    }

    public function delete($paths): bool
    {
        return $this->storage->delete($paths);
    }

    public function download(string $path, ?string $name = null, array $headers = [], string $disposition = 'attachment')
    {
        // Verify the entire authenticated file before sending response headers.
        $stream = $this->readStream($path);

        return response()->streamDownload(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, $name ?? basename($path), array_replace(['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'], $headers), $disposition);
    }

    private function record($output, array $data): void
    {
        $this->write($output, Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR))."\n");
    }

    private function readRecord($input): array
    {
        $line = fgets($input, 262144);
        if ($line === false || ! str_ends_with($line, "\n")) {
            throw new \RuntimeException('Private record is incomplete');
        }

        return json_decode(Crypt::decryptString(rtrim($line, "\r\n")), true, 512, JSON_THROW_ON_ERROR);
    }

    private function write($output, string $bytes): void
    {
        $length = strlen($bytes);
        $offset = 0;
        while ($offset < $length) {
            $written = fwrite($output, substr($bytes, $offset));
            if (! $written) {
                throw new \RuntimeException('Private storage write failed');
            }
            $offset += $written;
        }
    }
}
