<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * ترجمة آلية بالذكاء الاصطناعي لمحتوى الأدمن (عنوان/وصف/شروط المنح... إلخ)
 * من العربي للإنجليزي عند تصفح الموقع بالوضع الإنجليزي، بدون أي تدخل يدوي
 * من الأدمن. النتيجة تتخزّن بالـ cache للأبد (مفتاحها هاش المحتوى نفسه) حتى
 * ما نعيد استدعاء الـ API لنفس النص مرتين - أول زيارة فقط بتستنى الترجمة.
 */
class TranslationService
{
    private const CACHE_PREFIX = 'ai_translate_v2_';

    private AiCompletionService $ai;

    public function __construct(?AiCompletionService $ai = null)
    {
        $this->ai = $ai ?? new AiCompletionService();
    }

    /**
     * يترجم نص واحد (عادي أو HTML) للإنجليزي، مع كاش دائم بالنص كمفتاح.
     * لو الترجمة فشلت (لأي سبب) بيرجع النص الأصلي كما هو، حتى ما تنكسر
     * الصفحة أبداً - أسوأ حالة ممكنة هي ظهور نص عربي بصفحة إنجليزية.
     */
    public function translate(?string $text, string $target = 'en'): ?string
    {
        $text = $text === null ? null : trim($text);

        if (blank($text) || $this->looksEmptyHtml($text)) {
            return $text;
        }

        if (!$this->containsArabic($text)) {
            return $text;
        }

        $cacheKey = self::CACHE_PREFIX . $target . '_' . md5($text);

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $translated = $this->callAi($text, $target);

        // A temporary provider failure must not permanently cache Arabic as the
        // English result. Return the original safely and retry on the next view.
        if ($translated === null) {
            return $text;
        }

        Cache::forever($cacheKey, $translated);

        return $translated;
    }

    /**
     * يترجم مصفوفة نصوص قصيرة (مثل الوسوم/التصنيفات) بنداء واحد بدل نداء
     * منفصل لكل عنصر، لتقليل استهلاك الـ API وسرعة الاستجابة.
     */
    public function translateList(array $items, string $target = 'en'): array
    {
        $items = array_values(array_filter($items, fn ($i) => is_string($i) && $i !== ''));
        if (empty($items)) {
            return [];
        }

        $hasArabic = false;
        foreach ($items as $item) {
            if ($this->containsArabic($item)) {
                $hasArabic = true;
                break;
            }
        }
        if (!$hasArabic) {
            return $items;
        }

        $cacheKey = self::CACHE_PREFIX . $target . '_list_' . md5(implode('|', $items));

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $joined = implode("\n", array_map(fn ($i, $idx) => ($idx + 1) . '. ' . $i, $items, array_keys($items)));
        $translated = $this->callAi($joined, $target, isList: true);

        if (!$translated) {
            return $items;
        }

        $lines = preg_split('/\r?\n/', trim($translated));
        $result = [];
        foreach ($lines as $line) {
            $clean = preg_replace('/^\s*\d+[\.\)]\s*/', '', $line);
            if ($clean !== '') {
                $result[] = trim($clean);
            }
        }

        if (count($result) !== count($items)) {
            return $items;
        }

        Cache::forever($cacheKey, $result);

        return $result;
    }

    private function callAi(string $text, string $target, bool $isList = false): ?string
    {
        $languageName = $target === 'en' ? 'English' : $target;

        $systemPrompt = $isList
            ? "You are a professional translator. Translate each numbered line from Arabic to {$languageName}. "
              . "Keep the exact same numbering format (e.g. \"1. \"). Keep proper nouns (university/place names) accurate. "
              . "Output ONLY the translated numbered lines, nothing else - no preface, no notes."
            : "You are a professional translator for a scholarships platform. Translate the given text from Arabic to {$languageName}. "
              . "If the text contains HTML tags, preserve them exactly and only translate the visible text content inside them. "
              . "Keep proper nouns (university/country/organization names) accurate and natural in {$languageName}. "
              . "Output ONLY the translated text, with no preface, no quotes, and no explanations.";

        $result = $this->ai->complete([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $text],
        ], ['temperature' => 0.2, 'max_tokens' => 2048, 'timeout' => 20]);

        if (!$result['success']) {
            Log::warning('TranslationService: AI translation failed: ' . $result['error']);
            return null;
        }

        return trim($result['content']);
    }

    private function containsArabic(string $text): bool
    {
        return (bool) preg_match('/\p{Arabic}/u', $text);
    }

    private function looksEmptyHtml(string $text): bool
    {
        return trim(strip_tags($text)) === '';
    }
}
