<?php

namespace Tests\Unit;

use App\Services\UiTranslationCatalog;
use Tests\TestCase;

class UiTranslationCatalogTest extends TestCase
{
    public function test_english_catalog_contains_no_untranslated_arabic_and_covers_literal_keys(): void
    {
        $catalog = json_decode(file_get_contents(lang_path('en.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($catalog as $key => $value) {
            $this->assertNotSame('', trim($value), $key);
            $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', $value, $key);
        }
        foreach ([resource_path('views'), app_path('Http/Controllers')] as $directory) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory)) as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                preg_match_all("~__\\(\\s*'((?:\\\\.|[^'\\\\])*)'~", file_get_contents($file->getPathname()), $matches);
                foreach ($matches[1] as $literal) {
                    $key = str_replace(["\\'", '\\\\'], ["'", '\\'], $literal);
                    if (preg_match('/\p{Arabic}/u', $key)) {
                        $this->assertArrayHasKey($key, $catalog, $file->getPathname());
                    }
                }
            }
        }
        $this->assertSame('Log in', app(UiTranslationCatalog::class)->all()['تسجيل الدخول']);
    }
}
