@if(app()->getLocale() === 'en')
    <script type="application/json" id="orbit-pending-translations">@json(['url' => route('locale.content'), 'csrf' => csrf_token(), 'batches' => app(\App\Services\DeferredTranslations::class)->batches()])</script>
@endif
