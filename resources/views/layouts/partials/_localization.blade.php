@once
    @if(app()->getLocale() === 'en')
        <script type="application/json" id="orbit-translations">@json(app(\App\Services\UiTranslationCatalog::class)->all())</script>
        <script src="{{ asset('assets/js/localization.js') }}?v=1"></script>
    @endif
@endonce
