@once
    @if(app()->getLocale() === 'en')
        <script type="application/json" id="orbit-translations">@json(app(\App\Services\UiTranslationCatalog::class)->all())</script>
        <script src="{{ asset('assets/js/localization.js') }}?v=2"></script>
    @endif
@endonce
