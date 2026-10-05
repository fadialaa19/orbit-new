<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TranslationService
{
    private const CACHE_PREFIX = 'ai_translate_v3_';
    private AiCompletionService $ai;

    public function __construct(?AiCompletionService $ai = null)
    {
        $this->ai = $ai ?? new AiCompletionService();
    }

    public function translate(?string $text, string $target = 'en'): ?string
    {
        if ($text === null || trim($text) === '' || $target === 'ar' || !$this->containsArabic(html_entity_decode($text))) {
            return $text;
        }
        $local = __($text, [], $target);
        if ($local !== $text && !$this->containsArabic($local)) {
            return $local;
        }
        $key = self::CACHE_PREFIX.$target.'_'.md5($text);
        $cached = Cache::get($key);
        if (is_string($cached) && trim($cached) !== '' && !$this->containsArabic(strip_tags($cached))) {
            return $cached;
        }
        if (!preg_match('/<\/?[a-z][^>]*>/i', $text) && app(DeferredTranslations::class)->shouldDefer()) {
            app(DeferredTranslations::class)->add($text);
            return $text;
        }
        if (preg_match('/<\/?[a-z][^>]*>/i', $text)) {
            $translated = $this->translateHtml($text, $target);
        } elseif (mb_strlen($text) > 4000) {
            $translated = $this->translateLongText($text, $target);
        } else {
            $translated = $this->callAi($text, $target);
        }
        if ($translated === null || $translated === $text || $this->containsArabic(strip_tags($translated))) {
            return $text;
        }
        Cache::forever($key, $translated);
        return $translated;
    }

    public function translateList(array $items, string $target = 'en'): array
    {
        $items = array_values(array_filter($items, fn ($item) => is_string($item) && trim($item) !== ''));
        if (!$items || $target === 'ar' || !array_filter($items, fn ($item) => $this->containsArabic($item))) {
            return $items;
        }
        $key = self::CACHE_PREFIX.$target.'_list_'.md5(json_encode($items, JSON_UNESCAPED_UNICODE));
        $cached = Cache::get($key);
        if (is_array($cached) && count($cached) === count($items) && !array_filter($cached, fn ($item) => $this->containsArabic($item))) {
            return $cached;
        }
        $result = $items;
        $pending = [];
        foreach ($items as $index => $item) {
            if (!$this->containsArabic($item)) {
                continue;
            }
            $local = __($item, [], $target);
            if ($local !== $item && !$this->containsArabic($local)) {
                $result[$index] = $local;
            } elseif (app(DeferredTranslations::class)->shouldDefer()) {
                app(DeferredTranslations::class)->add($item);
            } elseif (mb_strlen($item) > 4000) {
                $translated = $this->translate($item, $target);
                if ($translated === $item || $this->containsArabic($translated)) {
                    return $items;
                }
                $result[$index] = $translated;
            } else {
                $pending[$index] = $item;
            }
        }
        $chunks = [];
        $chunk = [];
        $length = 0;
        foreach ($pending as $index => $item) {
            if ($chunk && (count($chunk) >= 30 || $length + mb_strlen($item) > 6000)) {
                $chunks[] = $chunk;
                $chunk = [];
                $length = 0;
            }
            $chunk[$index] = $item;
            $length += mb_strlen($item);
        }
        if ($chunk) {
            $chunks[] = $chunk;
        }
        foreach ($chunks as $chunk) {
            $numbered = [];
            foreach (array_values($chunk) as $index => $item) {
                $numbered[] = ($index + 1).'. '.preg_replace('/\s+/u', ' ', trim($item));
            }
            $translated = $this->callAi(implode("\n", $numbered), $target, true);
            if ($translated === null) {
                return $items;
            }
            $lines = array_values(array_filter(preg_split('/\r?\n/', trim($translated)), fn ($line) => trim($line) !== ''));
            if (count($lines) !== count($chunk)) {
                return $items;
            }
            foreach (array_keys($chunk) as $position => $index) {
                if (!preg_match('/^\s*'.($position + 1).'[.)]\s*(.+)$/u', $lines[$position], $match)) {
                    return $items;
                }
                $result[$index] = trim($match[1]);
            }
        }
        if (array_filter($result, fn ($item) => $this->containsArabic($item))) {
            return $result;
        }
        Cache::forever($key, $result);
        foreach ($items as $index => $item) {
            Cache::forever(self::CACHE_PREFIX.$target.'_'.md5($item), $result[$index]);
        }
        return $result;
    }

    private function translateHtml(string $html, string $target): ?string
    {
        // Preserve tags/attributes exactly; translate only visible text nodes.
        $parts = preg_split(
            '~(<!--.*?-->|<script\b.*?</script>|<style\b.*?</style>|<(?:[^>"\']|"[^"]*"|\'[^\']*\')*>)~si',
            $html, -1, PREG_SPLIT_DELIM_CAPTURE
        );
        $texts = [];
        foreach ($parts as $index => $part) {
            if ($part === '' || $part[0] === '<') {
                continue;
            }
            $visible = html_entity_decode($part, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($this->containsArabic($visible)) {
                $texts[$index] = trim($visible);
            }
        }
        if (!$texts) {
            return $html;
        }
        $translated = $this->translateList(array_values($texts), $target);
        if ($translated === array_values($texts) || array_filter($translated, fn ($value) => $this->containsArabic($value))) {
            return null;
        }
        foreach (array_keys($texts) as $position => $index) {
            preg_match('/^(\s*)/u', $parts[$index], $start);
            preg_match('/(\s*)$/u', $parts[$index], $end);
            $parts[$index] = $start[1].htmlspecialchars($translated[$position], ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8').$end[1];
        }
        return implode('', $parts);
    }

    private function translateLongText(string $text, string $target): ?string
    {
        $chunks = [];
        $current = '';
        foreach (preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if ($current !== '' && mb_strlen($current.$part) > 4000) {
                $chunks[] = $current;
                $current = '';
            }
            $current .= $part;
        }
        if ($current !== '') {
            $chunks[] = $current;
        }
        $output = [];
        foreach ($chunks as $chunk) {
            $translated = $this->callAi(trim($chunk), $target);
            if ($translated === null) {
                return null;
            }
            preg_match('/^(\s*)/u', $chunk, $start);
            preg_match('/(\s*)$/u', $chunk, $end);
            $output[] = $start[1].$translated.$end[1];
        }
        return implode('', $output);
    }

    private function callAi(string $text, string $target, bool $isList = false): ?string
    {
        $language = $target === 'en' ? 'English' : $target;
        $prompt = $isList
            ? "Translate every numbered line from Arabic to {$language}. Keep exactly the same number of lines and numbering (1. , 2. , ...). Each translation must be on its own line. Preserve numbers, proper nouns, placeholders and meaning. Return ONLY the translated numbered lines."
            : "Translate the text from Arabic to {$language} for a scholarships platform. Preserve numbers, proper nouns, placeholders and meaning. Return the COMPLETE translated text, with no preface, quotes, markdown fences or explanations.";
        $result = $this->ai->complete([
            ['role' => 'system', 'content' => $prompt],
            ['role' => 'user', 'content' => $text],
        ], ['temperature' => 0.1, 'max_tokens' => 8192, 'timeout' => 4,
            'gemini_timeout' => 8, 'gemini_attempts' => 1]);
        $translated = trim($result['content'] ?? '');
        if (!($result['success'] ?? false) || in_array($result['finish_reason'] ?? null, ['length', 'MAX_TOKENS'], true) || $translated === '' || $translated === trim($text)
            || $this->containsArabic($translated) || str_starts_with($translated, str_repeat(chr(96), 3))) {
            Log::warning('TranslationService: failed or untranslated content; leaving original uncached.');
            return null;
        }
        return $translated;
    }

    private function containsArabic(string $text): bool
    {
        return (bool) preg_match('/\p{Arabic}/u', $text);
    }
}
