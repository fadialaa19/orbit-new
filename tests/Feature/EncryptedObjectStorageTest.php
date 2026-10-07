<?php

namespace Tests\Feature;

use App\Services\EncryptedObjectStorage;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EncryptedObjectStorageTest extends TestCase
{
    public function test_public_bucket_contains_ciphertext_and_download_restores_exact_original_bytes(): void
    {
        $backing = Storage::fake('encrypted-test');
        $disk = new EncryptedObjectStorage($backing);
        $bytes = str_repeat("\x00\xffPrivate-document\n", 10000);
        $this->assertTrue($disk->put('private/document.pdf', $bytes));
        $this->assertStringNotContainsString('Private-document', $backing->get('private/document.pdf'));
        $this->assertSame($bytes, $disk->get('private/document.pdf'));
        $download = $disk->download('private/document.pdf', 'document.pdf');
        ob_start();
        $download->sendContent();
        $actual = ob_get_clean();
        $this->assertSame($bytes, $actual);
        $backing->put('private/swapped.pdf', $backing->get('private/document.pdf'));
        try {
            $disk->get('private/swapped.pdf');
            $this->fail('A swapped file was accepted');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('manifest', $exception->getMessage());
        }
        $lines = explode("\n", rtrim($backing->get('private/document.pdf'), "\n"));
        array_pop($lines);
        $backing->put('private/document.pdf', implode("\n", $lines)."\n");
        $this->expectException(\RuntimeException::class);
        $disk->get('private/document.pdf');
    }
}
