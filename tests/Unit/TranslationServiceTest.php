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

        $this->assertSame('تفاصيل المنحة', $service->translate('تفاصيل المنحة'));
        $this->assertSame('Scholarship details', $service->translate('تفاصيل المنحة'));

        // The successful second response is cached, so this makes no third AI call.
        $this->assertSame('Scholarship details', $service->translate('تفاصيل المنحة'));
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
}
