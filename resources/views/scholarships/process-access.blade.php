<div class="orbit-ui">
@if($scholarship->process_enabled && !$scholarship->canReadApplicationProcess())
<section class="max-w-6xl mx-auto p-6 my-6 border rounded-2xl bg-white dark:bg-navy-800 space-y-3">
    <h2 class="font-black text-xl">{{ __('آلية التقديم لهذه المنحة') }} 🔒</h2>
    <p>{{ $scholarship->process_locked_message ?: __('هذه خدمة مدفوعة، يرجى طلب الوصول والتواصل مع الإدارة لتفعيلها.') }}</p>
    <p>{{ __('سعر التفعيل') }}: {{ $scholarship->process_price }} ILS</p>
    @auth
    <form action="{{ route('dashboard.scholarships.process.request', $scholarship) }}" method="POST">@csrf<button class="bg-gold-600 text-white rounded-xl p-3">{{ __('طلب الوصول') }}</button></form>
    @else <a href="{{ route('login') }}">{{ __('تسجيل الدخول') }}</a> @endauth
</section>
@endif

</div>
