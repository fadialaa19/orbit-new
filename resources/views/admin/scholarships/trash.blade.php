@extends('layouts.admin')

@section('title', __('سلة المنح المحذوفة'))
@section('breadcrumb', __('سلة المنح'))

@section('content')
<div class="max-w-full mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-[2rem] border border-slate-100 shadow-sm">
        <div>
            <h1 class="text-xl font-black text-slate-900">{{ __('سلة المنح المحذوفة') }}</h1>
            <p class="text-xs text-slate-400 mt-1">{{ __('يمكن استعادة المنحة أو حذفها نهائيًا.') }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.scholarships.index') }}" class="px-5 py-3 bg-slate-100 text-slate-600 rounded-xl text-xs font-black">{{ __('العودة للمنح') }}</a>
            @if($scholarships->total())
            <form action="{{ route('admin.scholarships.trash.empty') }}" method="POST" onsubmit="return confirm('حذف كل المنح الموجودة في السلة نهائيًا؟ لا يمكن التراجع.')">
                @csrf @method('DELETE')
                <button class="px-5 py-3 bg-rose-600 text-white rounded-xl text-xs font-black">{{ __('إفراغ السلة') }}</button>
            </form>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($scholarships as $scholarship)
                <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="font-black text-slate-800">{{ $scholarship->title_ar }}</h2>
                        <p class="text-xs text-slate-400 mt-1">{{ $scholarship->university }} {{ __('· حُذفت') }} {{ $scholarship->deleted_at?->diffForHumans() }}</p>
                    </div>
                    <div class="flex gap-2">
                        <form action="{{ route('admin.scholarships.trash.restore', $scholarship->id) }}" method="POST">@csrf @method('PATCH')<button class="px-4 py-2 bg-emerald-50 text-emerald-700 rounded-xl text-xs font-black">{{ __('استعادة') }}</button></form>
                        <form action="{{ route('admin.scholarships.trash.force-delete', $scholarship->id) }}" method="POST" onsubmit="return confirm('حذف هذه المنحة نهائيًا؟')">@csrf @method('DELETE')<button class="px-4 py-2 bg-rose-50 text-rose-700 rounded-xl text-xs font-black">{{ __('حذف نهائي') }}</button></form>
                    </div>
                </div>
            @empty
                <div class="p-16 text-center text-slate-400 font-bold">{{ __('سلة المنح فارغة.') }}</div>
            @endforelse
        </div>
        @if($scholarships->hasPages())<div class="p-5 border-t border-slate-100">{{ $scholarships->links() }}</div>@endif
    </div>
</div>
@endsection
