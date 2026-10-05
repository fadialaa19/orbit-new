<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AiCompletionService;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Mockery;
use Tests\TestCase;

class DeferredTranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_pages_never_wait_for_external_translation(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        $this->actingAs(User::factory()->create(['status' => 'active']));
        foreach (['/dashboard/student', '/dashboard/scholarships', '/dashboard/announcements', '/dashboard/xp'] as $path) {
            $this->withSession(['locale' => 'en'])->get($path)->assertOk()
                ->assertSee('orbit-pending-translations', false);
        }
        Http::assertNothingSent();
    }

    public function test_unknown_content_is_deferred_then_translated_and_cached(): void
    {
        Cache::flush();
        $text = 'هذه فقرة تجريبية جديدة لتأجيل الترجمة';
        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')->once()->andReturn([
            'success' => true, 'content' => '1. A new paragraph translated in the background.',
        ]);
        $this->app->instance(AiCompletionService::class, $ai);
        $this->app->bind(TranslationService::class, fn () => new TranslationService($ai));
        Route::middleware('web')->get('/test-deferred-content', function () use ($text) {
            $html = app(TranslationService::class)->translate('<p><strong>'.$text.'</strong></p>');
            return $html.view('layouts.partials._deferred-translations')->render();
        });
        $response = $this->withSession(['locale' => 'en'])->get('/test-deferred-content')->assertOk();
        $response->assertSee('<strong>'.$text.'</strong>', false);
        preg_match('~id="orbit-pending-translations">(.*?)</script>~s', $response->getContent(), $match);
        $config = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $config['batches']);
        $this->postJson('/locale-content', $config['batches'][0])->assertOk()
            ->assertJsonPath('translations.'.$text, 'A new paragraph translated in the background.');
        $this->get('/test-deferred-content')->assertOk()->assertSee('<strong>A new paragraph translated in the background.</strong>', false);
    }

    public function test_provider_failure_does_not_break_the_page_and_can_be_retried(): void
    {
        Cache::flush();
        $text = 'نص تجريبي لفشل المزود المؤقت';
        $ai = Mockery::mock(AiCompletionService::class);
        $ai->shouldReceive('complete')->twice()->andReturn(
            ['success' => false, 'content' => ''],
            ['success' => true, 'content' => '1. Recovered translation.'],
        );
        $this->app->bind(TranslationService::class, fn () => new TranslationService($ai));
        $batch = ['token' => Crypt::encryptString(json_encode(['texts' => [$text], 'expires' => time() + 600]))];
        $this->withSession(['locale' => 'en'])->postJson('/locale-content', $batch)->assertOk()->assertJson(['translations' => []]);
        $this->postJson('/locale-content', $batch)->assertOk()->assertJsonPath('translations.'.$text, 'Recovered translation.');
    }

    public function test_unsigned_expired_or_arabic_requests_cannot_call_translation_provider(): void
    {
        Http::fake();
        $this->withSession(['locale' => 'en'])->postJson('/locale-content', ['token' => 'tampered'])->assertUnprocessable();
        $token = Crypt::encryptString(json_encode(['texts' => ['نص قديم'], 'expires' => time() - 1]));
        $this->postJson('/locale-content', ['token' => $token])->assertUnprocessable();
        $token = Crypt::encryptString(json_encode(['texts' => ['نص جديد'], 'expires' => time() + 600]));
        $this->withSession(['locale' => 'ar'])->postJson('/locale-content', ['token' => $token])->assertUnprocessable();
        Http::assertNothingSent();
    }
}
