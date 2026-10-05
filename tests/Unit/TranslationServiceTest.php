<?php

namespace Tests\Unit;

use App\Services\AiCompletionService;
use App\Services\TranslationService;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    public function test_failed_translation_is_not_cached_and_is_retried(): void
    {
        Cache::flush();

        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')
            ->twice()
            ->andReturn(
                ['success' => false, 'content' => '', 'provider' => null, 'error' => 'temporary failure'],
                ['success' => true, 'content' => 'Scholarship details', 'provider' => 'test', 'error' => null],
            );

        $service = new TranslationService($ai);

        $this->assertSame('تفاصيل المنحة التجريبية الجديدة', $service->translate('تفاصيل المنحة التجريبية الجديدة'));
        $this->assertSame('Scholarship details', $service->translate('تفاصيل المنحة التجريبية الجديدة'));

        // The successful second response is cached, so this makes no third AI call.
        $this->assertSame('Scholarship details', $service->translate('تفاصيل المنحة التجريبية الجديدة'));
    }

    public function test_invalid_list_translation_is_not_cached(): void
    {
        Cache::flush();

        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')
            ->twice()
            ->andReturn(
                ['success' => true, 'content' => '1. Only one item', 'provider' => 'test', 'error' => null],
                ['success' => true, 'content' => "1. Tuition fees\n2. Accommodation", 'provider' => 'test', 'error' => null],
            );

        $service = new TranslationService($ai);
        $items = ['الرسوم الدراسية', 'السكن'];

        $this->assertSame($items, $service->translateList($items));
        $this->assertSame(['Tuition fees', 'Accommodation'], $service->translateList($items));
    }

    public function test_untranslated_success_is_rejected_and_retried(): void
    {
        Cache::flush();
        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')->twice()->andReturn(
            ['success' => true, 'content' => 'نص ترجمة تجريبية', 'error' => null],
            ['success' => true, 'content' => 'Translated test content', 'error' => null],
        );
        $service = new TranslationService($ai);
        $this->assertSame('نص ترجمة تجريبية', $service->translate('نص ترجمة تجريبية'));
        $this->assertSame('Translated test content', $service->translate('نص ترجمة تجريبية'));
    }

    public function test_html_translation_preserves_links_styles_and_images(): void
    {
        Cache::flush();
        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')->once()->andReturn([
            'success' => true,
            'content' => "1. Test heading\n2. Test scholarship paragraph\n3. Apply for this test scholarship",
            'error' => null,
        ]);
        $service = new TranslationService($ai);
        $html = '<h2>عنوان تجريبي للترجمة</h2><p class="ql-align-center" style="color:red"><strong>فقرة منحة تجريبية</strong> <a href="https://example.com/apply?a=1&amp;b=2" target="_blank">التقديم لهذه المنحة التجريبية</a><img src="/image.png"></p>';
        $expected = '<h2>Test heading</h2><p class="ql-align-center" style="color:red"><strong>Test scholarship paragraph</strong> <a href="https://example.com/apply?a=1&amp;b=2" target="_blank">Apply for this test scholarship</a><img src="/image.png"></p>';
        $this->assertSame($expected, $service->translate($html));
        $this->assertSame($expected, $service->translate($html));
    }

    public function test_model_output_cannot_inject_markup_into_translated_text(): void
    {
        Cache::flush();
        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')->once()->andReturn([
            'success' => true, 'content' => '1. Test <script>alert(1)</script>', 'error' => null,
        ]);
        $service = new TranslationService($ai);
        $this->assertSame('<p>Test &lt;script&gt;alert(1)&lt;/script&gt;</p>', $service->translate('<p>نص تجريبي غير موجود</p>'));
    }

    public function test_token_limited_response_is_not_cached(): void
    {
        Cache::flush();
        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')->twice()->andReturn(
            ['success' => true, 'content' => 'Incomplete response', 'finish_reason' => 'MAX_TOKENS', 'error' => null],
            ['success' => true, 'content' => 'Complete test description', 'error' => null],
        );
        $service = new TranslationService($ai);
        $this->assertSame('وصف تجريبي طويل جديد', $service->translate('وصف تجريبي طويل جديد'));
        $this->assertSame('Complete test description', $service->translate('وصف تجريبي طويل جديد'));
    }

    public function test_long_text_is_translated_without_losing_sections(): void
    {
        Cache::flush();
        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')->atLeast()->twice()->andReturnUsing(function ($messages) {
            return ['success' => true, 'content' => str_replace('اختبارطويل', 'LongTest', $messages[1]['content']), 'error' => null];
        });
        $service = new TranslationService($ai);
        $source = str_repeat('اختبارطويل ', 1200);
        $this->assertSame(str_repeat('LongTest ', 1200), $service->translate($source));
    }

    public function test_long_html_paragraph_is_split_and_keeps_its_markup(): void
    {
        Cache::flush();
        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')->atLeast()->twice()->andReturnUsing(function ($messages) {
            return ['success' => true, 'content' => str_replace('اختبارطويل', 'LongTest', $messages[1]['content'])];
        });
        $source = '<p><strong>'.str_repeat('اختبارطويل ', 1200).'</strong></p>';
        $expected = '<p><strong>'.str_repeat('LongTest ', 1200).'</strong></p>';
        $this->assertSame($expected, (new TranslationService($ai))->translate($source));
    }
}
