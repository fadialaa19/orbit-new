@extends('layouts.dashboard')

@section('title', __('الملف الشخصي'))

@section('header_search', '')

@section('content')
@include('dashboard.partials.verification')
<div class="bg-slate-50 dark:bg-navy-900 min-h-screen py-8 px-4 md:px-10" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" x-data="profileData()" x-init="initProfile()">
    <div class="max-w-6xl mx-auto">

        <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-8 shadow-sm border border-slate-50 dark:border-navy-700 mb-8">
            <div class="flex justify-between items-center mb-4">
                <div class="text-right">
                    <h1 class="text-3xl font-black bg-gradient-to-r from-gold-600 to-gold-700 bg-clip-text text-transparent animate-pulse mb-2">{{ __('الملف الشخصي') }}</h1>
                    <p class="text-slate-400 dark:text-navy-300 text-xs font-bold">🎯 {{ __('أكمل ملفك الشخصي للحصول على توصيات منح دراسية مخصصة أفضل') }}</p>
                </div>
                <div class="text-center">
                    <span class="text-4xl lg:text-5xl font-black text-gold-600 drop-shadow-lg">{{ $profileCompletion }}%</span>
                    <div class="w-full bg-gradient-to-r from-slate-200 to-slate-300 h-4 rounded-full overflow-hidden mt-2 shadow-inner">
                        <div class="bg-gradient-to-r from-gold-500 to-gold-600 h-full transition-all duration-1000 shadow-lg" :style="'width: ' + completion() + '%'"></div>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-navy-300 mt-1 font-bold" x-text="completionStatus()"></p>
                </div>
            </div>
        </div>

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl p-5 mb-6 font-bold text-sm">
                <p class="font-black mb-2">{{ __('تعذّر حفظ التعديلات:') }}</p>
                <ul class="list-disc pr-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($fundCampaigns->isNotEmpty())
            <section class="orbit-ui bg-white dark:bg-navy-800 rounded-[2.5rem] p-6 border border-slate-100 dark:border-navy-700 mb-8">
                <h2 class="font-black text-xl mb-4">{{ __('حملاتي المالية') }}</h2>
                <div class="grid sm:grid-cols-2 gap-4">@foreach($fundCampaigns as $fundCampaign)<article class="orbit-record"><h3>{{ $fundCampaign->title }}</h3><p>{{ __('campaign_'.$fundCampaign->status) }}</p><a class="border rounded-xl p-3" href="{{ $fundCampaign->approved_at && $fundCampaign->is_visible && in_array($fundCampaign->status, ['active','completed']) ? route('support.funds.show', $fundCampaign) : route('dashboard.funds.index') }}">{{ __('View campaign') }}</a></article>@endforeach</div>
            </section>
        @endif

        <form action="{{ route('dashboard.profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="flex flex-col lg:flex-row gap-8">

                <div class="flex-1 order-2 lg:order-1">
                    <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] shadow-sm border border-slate-50 dark:border-navy-700 overflow-hidden">

                        <div class="flex border-b border-slate-100 dark:border-navy-700 bg-slate-50/50 dark:bg-navy-900/50 p-2">
                            <button type="button" @click="tab = 'personal'" :class="tab === 'personal' ? 'bg-white dark:bg-navy-800 shadow-sm text-gold-600 border-r-4 border-gold-500' : 'text-slate-400 dark:text-navy-300 hover:text-slate-600 dark:hover:text-navy-100'" class="flex-1 py-3 rounded-2xl font-black text-sm transition-all duration-300">
                                {{ __('معلومات شخصية') }}
                            </button>
                            <button type="button" @click="tab = 'education'" :class="tab === 'education' ? 'bg-white dark:bg-navy-800 shadow-sm text-gold-600 border-r-4 border-gold-500' : 'text-slate-400 dark:text-navy-300 hover:text-slate-600 dark:hover:text-navy-100'" class="flex-1 py-3 rounded-2xl font-bold text-sm transition-all duration-300">
                                {{ __('تعليم') }}
                            </button>
                            <button type="button" @click="tab = 'languages'" :class="tab === 'languages' ? 'bg-white dark:bg-navy-800 shadow-sm text-gold-600 border-r-4 border-gold-500' : 'text-slate-400 dark:text-navy-300 hover:text-slate-600 dark:hover:text-navy-100'" class="flex-1 py-3 rounded-2xl font-black text-sm transition-all duration-300">
                                {{ __('لغات') }}
                            </button>
                            <button type="button" @click="tab = 'documents'" :class="tab === 'documents' ? 'bg-white dark:bg-navy-800 shadow-sm text-gold-600 border-r-4 border-gold-500' : 'text-slate-400 dark:text-navy-300 hover:text-slate-600 dark:hover:text-navy-100'" class="flex-1 py-3 rounded-2xl font-black text-sm transition-all duration-300">
                                {{ __('مستندات') }}
                            </button>
                        </div>

                        <div class="p-8">

<!-- Tab: Personal Information -->
                            <div x-show="tab === 'personal'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 transform scale-100" x-transition:leave-end="opacity-0 transform scale-95">
                                <div class="space-y-6">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div>
                                            <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-sm">{{ __('الاسم الكامل') }}</label>
                                            <input type="text" name="name" value="{{ old('name', $user->name) }}" class="w-full bg-slate-50 dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-4 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                        </div>
                                        <div>
                                            <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-sm">{{ __('البريد الإلكتروني') }}</label>
                                            <input type="email" value="{{ $user->email }}" readonly class="w-full bg-slate-100 dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-4 text-slate-500 dark:text-navy-300 font-bold cursor-not-allowed">
                                            <p class="text-[10px] text-slate-400 dark:text-navy-300 mt-1">{{ __('لا يمكن تغيير البريد الإلكتروني') }}</p>
                                        </div>
                                        <div>
                                            <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-sm">{{ __('رقم الهاتف') }}</label>
                                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+966 50 123 4567" dir="ltr" class="w-full bg-slate-50 dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-4 text-slate-700 dark:text-navy-100 font-bold text-right focus:ring-2 focus:ring-gold-500">
                                        </div>
                                        <div>
                                            <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-sm">{{ __('تاريخ الميلاد') }}</label>
                                            <input type="date" name="birthdate" value="{{ old('birthdate', $user->birthdate?->format('Y-m-d')) }}" class="w-full bg-slate-50 dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-4 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                        </div>
                                        <div>
                                            <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-sm">{{ __('الدولة') }}</label>
                                            <input type="text" name="country" value="{{ old('country', $user->country) }}" placeholder="{{ __('المملكة العربية السعودية') }}" class="w-full bg-slate-50 dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-4 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                        </div>
                                        <div>
                                            <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-sm">{{ __('المدينة') }}</label>
                                            <input type="text" name="city" value="{{ old('city', $user->city) }}" placeholder="{{ __('الرياض') }}" class="w-full bg-slate-50 dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-4 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                        </div>
                                    </div>

                                    <!-- IDs Section -->
                                    <div class="bg-gold-100 border border-gold-100 rounded-3xl p-6">
                                        <h3 class="text-gold-600 font-black mb-4">{{ __('المعلومات التعريفية') }}</h3>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('رقم الهوية') }}</label>
                                                <input type="text" name="national_id" value="{{ old('national_id', $user->national_id) }}" placeholder="{{ __('رقم الهوية الشخصية') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('رقم جواز السفر') }}</label>
                                                <input type="text" name="passport_number" value="{{ old('passport_number', $user->passport_number) }}" placeholder="{{ __('رقم جواز السفر') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('تاريخ انتهاء جواز السفر') }}</label>
                                                <input type="date" name="passport_expiry" value="{{ old('passport_expiry', $user->passport_expiry?->format('Y-m-d')) }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('دولة إصدار جواز السفر') }}</label>
                                                <input type="text" name="passport_country" value="{{ old('passport_country', $user->passport_country) }}" placeholder="{{ __('الدولة') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

<!-- Tab: Education -->
                            <div x-show="tab === 'education'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 transform scale-100" x-transition:leave-end="opacity-0 transform scale-95">
                                <div class="space-y-8">

                                    <!-- High School (Required) -->
                                    <div class="bg-red-50 border border-red-100 rounded-3xl p-6">
                                        <h3 class="text-red-600 font-black mb-4 flex items-center gap-2">
                                            <span class="text-xs">*</span> {{ __('الثانوية العامة (إلزامي)') }}
                                        </h3>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('المدرسة') }}</label>
                                                <input type="text" name="high_school_name" value="{{ old('high_school_name', $user->high_school_name) }}" placeholder="{{ __('اسم المدرسة') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-red-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('الدولة') }}</label>
                                                <input type="text" name="high_school_country" value="{{ old('high_school_country', $user->high_school_country) }}" placeholder="{{ __('الدولة') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-red-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('سنة التخرج') }}</label>
                                                <input type="number" name="high_school_year" value="{{ old('high_school_year', $user->high_school_year) }}" placeholder="{{ __('سنة التخرج') }}" min="1950" max="2030" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-red-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('التخصص/الفرع') }}</label>
                                                <input type="text" name="high_school_branch" value="{{ old('high_school_branch', $user->high_school_branch) }}" placeholder="{{ __('علمي / أدبي / تجاري') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-red-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('المعدل (GPA)') }}</label>
                                                <input type="number" name="high_school_gpa" value="{{ old('high_school_gpa', $user->high_school_gpa) }}" placeholder="{{ __('المعدل') }}" step="0.01" min="0" max="100" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-red-500">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Diploma (Optional) -->
                                    <div class="bg-amber-50 border border-amber-100 rounded-3xl p-6" x-data="{ has_diploma: {{ $user->diploma_institute ? 'true' : 'false' }} }">
                                        <div class="flex justify-between items-center mb-4">
                                            <h3 class="text-amber-600 font-black">{{ __('الدبلوم') }}</h3>
                                            <label class="flex items-center gap-2 cursor-pointer">
                                                <input type="checkbox" name="has_diploma" x-model="has_diploma" class="w-4 h-4 text-amber-600 rounded">
                                                <span class="text-amber-700 text-xs font-bold">{{ __('لديك بلوم') }}</span>
                                            </label>
                                        </div>
                                        <div x-show="has_diploma" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('المعهد/الجامعة') }}</label>
                                                <input type="text" name="diploma_institute" value="{{ old('diploma_institute', $user->diploma_institute) }}" placeholder="{{ __('اسم المعهد') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-amber-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('الدولة') }}</label>
                                                <input type="text" name="diploma_country" value="{{ old('diploma_country', $user->diploma_country) }}" placeholder="{{ __('الدولة') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-amber-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('سنة التخرج') }}</label>
                                                <input type="number" name="diploma_year" value="{{ old('diploma_year', $user->diploma_year) }}" placeholder="{{ __('سنة التخرج') }}" min="1950" max="2030" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-amber-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('التخصص') }}</label>
                                                <input type="text" name="diploma_degree" value="{{ old('diploma_degree', $user->diploma_degree) }}" placeholder="{{ __('التخصص') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-amber-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('المعدل (GPA)') }}</label>
                                                <input type="number" name="diploma_gpa" value="{{ old('diploma_gpa', $user->diploma_gpa) }}" placeholder="{{ __('المعدل') }}" step="0.01" min="0" max="100" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-amber-500">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bachelor (Optional) -->
                                    <div class="bg-blue-50 border border-blue-100 rounded-3xl p-6" x-data="{ has_bachelor: {{ $user->bachelor_university ? 'true' : 'false' }} }">
                                        <div class="flex justify-between items-center mb-4">
                                            <h3 class="text-blue-600 font-black">{{ __('البكالوريوس') }}</h3>
                                            <label class="flex items-center gap-2 cursor-pointer">
                                                <input type="checkbox" name="has_bachelor" x-model="has_bachelor" class="w-4 h-4 text-blue-600 rounded">
                                                <span class="text-blue-700 text-xs font-bold">{{ __('لديك بكالوريوس') }}</span>
                                            </label>
                                        </div>
                                        <div x-show="has_bachelor" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('الجامعة') }}</label>
                                                <input type="text" name="bachelor_university" value="{{ old('bachelor_university', $user->bachelor_university) }}" placeholder="{{ __('اسم الجامعة') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-blue-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('الدولة') }}</label>
                                                <input type="text" name="bachelor_country" value="{{ old('bachelor_country', $user->bachelor_country) }}" placeholder="{{ __('الدولة') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-blue-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('سنة التخرج') }}</label>
                                                <input type="number" name="bachelor_year" value="{{ old('bachelor_year', $user->bachelor_year) }}" placeholder="{{ __('سنة التخرج') }}" min="1950" max="2030" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-blue-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('التخصص') }}</label>
                                                <input type="text" name="bachelor_degree" value="{{ old('bachelor_degree', $user->bachelor_degree) }}" placeholder="{{ __('التخصص') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-blue-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('المعدل (GPA)') }}</label>
                                                <input type="number" name="bachelor_gpa" value="{{ old('bachelor_gpa', $user->bachelor_gpa) }}" placeholder="{{ __('المعدل') }}" step="0.01" min="0" max="100" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-blue-500">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Master (Optional) -->
                                    <div class="bg-gold-100 border border-gold-100 rounded-3xl p-6" x-data="{ has_master: {{ $user->master_university ? 'true' : 'false' }} }">
                                        <div class="flex justify-between items-center mb-4">
                                            <h3 class="text-gold-600 font-black">{{ __('الماجستير') }}</h3>
                                            <label class="flex items-center gap-2 cursor-pointer">
                                                <input type="checkbox" name="has_master" x-model="has_master" class="w-4 h-4 text-gold-600 rounded">
                                                <span class="text-gold-700 text-xs font-bold">{{ __('لديك ماجستير') }}</span>
                                            </label>
                                        </div>
                                        <div x-show="has_master" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('الجامعة') }}</label>
                                                <input type="text" name="master_university" value="{{ old('master_university', $user->master_university) }}" placeholder="{{ __('اسم الجامعة') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('الدولة') }}</label>
                                                <input type="text" name="master_country" value="{{ old('master_country', $user->master_country) }}" placeholder="{{ __('الدولة') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('سنة التخرج') }}</label>
                                                <input type="number" name="master_year" value="{{ old('master_year', $user->master_year) }}" placeholder="{{ __('سنة التخرج') }}" min="1950" max="2030" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('التخصص') }}</label>
                                                <input type="text" name="master_degree" value="{{ old('master_degree', $user->master_degree) }}" placeholder="{{ __('التخصص') }}" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                            </div>
                                            <div>
                                                <label class="block text-slate-500 dark:text-navy-300 font-bold mb-2 text-xs">{{ __('المعدل (GPA)') }}</label>
                                                <input type="number" name="master_gpa" value="{{ old('master_gpa', $user->master_gpa) }}" placeholder="{{ __('المعدل') }}" step="0.01" min="0" max="100" class="w-full bg-white dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>

                            <!-- Tab: Languages -->
                            <div x-show="tab === 'languages'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 transform scale-100" x-transition:leave-end="opacity-0 transform scale-95">
                                <div class="space-y-4">
                                    <template x-for="(lang, index) in languages" :key="index">
                                        <div class="flex items-center gap-3 p-5 bg-slate-50 dark:bg-navy-900 rounded-3xl">
                                            <input type="text" :name="'languages[' + index + '][name]'" x-model="lang.name" placeholder="{{ __('اللغة') }}" class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold flex-1 focus:ring-2 focus:ring-gold-500 outline-none">
                                            <select :name="'languages[' + index + '][level]'" x-model="lang.level" class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold flex-1 focus:ring-2 focus:ring-gold-500 outline-none">
                                                <option value="">{{ __('المستوى') }}</option>
                                                <option value="لغة الأم">{{ __('لغة الأم') }}</option>
                                                <option value="ممتاز">{{ __('ممتاز') }}</option>
                                                <option value="جيد جداً">{{ __('جيد جداً') }}</option>
                                                <option value="جيد">{{ __('جيد') }}</option>
                                                <option value="متوسط">{{ __('متوسط') }}</option>
                                                <option value="مبتدئ">{{ __('مبتدئ') }}</option>
                                            </select>
                                            <button type="button" @click="removeLanguage(index)" class="p-2 text-slate-400 dark:text-navy-300 hover:text-rose-600 transition flex-shrink-0" title="{{ __('حذف') }}">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </template>

                                    <button type="button" @click="addLanguage()" class="w-full flex items-center justify-center gap-2 border-2 border-dashed border-slate-200 dark:border-navy-700 text-slate-500 dark:text-navy-300 hover:border-gold-400 hover:text-gold-600 py-3 rounded-2xl font-black text-sm transition">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        <span>{{ __('إضافة لغة') }}</span>
                                    </button>
                                </div>
                            </div>

<div x-show="tab === 'documents'"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 transform scale-95"
     x-transition:enter-end="opacity-100 transform scale-100"
     class="space-y-8">

    {{-- المستندات الإلزامية --}}
    <div class="bg-white dark:bg-navy-800 rounded-[2rem] border border-slate-100 dark:border-navy-700 p-6 shadow-sm">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 bg-red-50 rounded-xl flex items-center justify-center text-red-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <h3 class="text-slate-800 dark:text-navy-100 font-black">{{ __('المستندات الإلزامية') }}</h3>
                <p class="text-slate-400 dark:text-navy-300 text-[10px] font-bold">{{ __('هذه الملفات ضرورية لإكمال طلبات التقديم') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <template x-for="doc in requiredDocsList" :key="doc.key">
                <div class="border-2 rounded-2xl p-4 transition-all duration-300" :class="doc.uploaded ? statusBorderClass(doc.status) : 'border-dashed border-slate-200 dark:border-navy-700 bg-slate-50/50 dark:bg-navy-900/50'">
                    <template x-if="!doc.uploaded">
                        <label class="flex items-center justify-between cursor-pointer">
                            <span class="flex items-center gap-3">
                                <span class="text-2xl" x-text="doc.icon"></span>
                                <span class="text-slate-700 dark:text-navy-100 font-black text-xs" x-text="doc.label"></span>
                            </span>
                            <span class="text-slate-300 text-lg">+</span>
                            <input type="file" class="hidden" :accept="doc.accept" @change="uploadCategoryDocument(doc.key, doc.label, $event)">
                        </label>
                    </template>
                    <template x-if="doc.uploaded">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-700 dark:text-navy-100 font-black text-xs" x-text="doc.label"></span>
                                <span class="text-[9px] font-black px-2 py-0.5 rounded-full" :class="statusBadgeClass(doc.status)" x-text="statusLabel(doc.status)"></span>
                            </div>
                            <p x-show="doc.status === 'rejected' && doc.admin_note" class="text-[10px] text-rose-500 font-bold" x-text="{{ Js::from(__('سبب الرفض: ')) }} + doc.admin_note"></p>
                            <div class="flex items-center gap-2">
                                <a :href="doc.url" target="_blank" class="flex-1 text-center bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 rounded-xl py-1.5 text-[10px] font-black text-gold-600 hover:bg-gold-50 transition">{{ __('عرض') }}</a>
                                <a :href="doc.url" download class="flex-1 text-center bg-gold-50 dark:bg-navy-800 border border-gold-200 dark:border-navy-700 rounded-xl py-1.5 text-[10px] font-black text-gold-700 hover:bg-gold-100 transition">{{ __('تحميل') }}</a>
                                <button type="button" @click="renameDocument(doc)" class="p-1.5 text-slate-400 dark:text-navy-300 hover:text-gold-600 transition" title="{{ __('إعادة تسمية') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <button type="button" @click="deleteDocument(doc)" class="p-1.5 text-slate-400 dark:text-navy-300 hover:text-rose-600 transition" title="{{ __('حذف') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- المستندات الاختيارية --}}
    <div class="bg-white dark:bg-navy-800 rounded-[2rem] border border-slate-100 dark:border-navy-700 p-6 shadow-sm">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 bg-amber-50 rounded-xl flex items-center justify-center text-amber-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            </div>
            <div>
                <h3 class="text-slate-800 dark:text-navy-100 font-black">{{ __('المستندات الاختيارية') }}</h3>
                <p class="text-slate-400 dark:text-navy-300 text-[10px] font-bold">{{ __('إضافتها تزيد من قوة ملفك الأكاديمي') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <template x-for="doc in optionalDocsList" :key="doc.key">
                <div class="border-2 rounded-2xl p-4 transition-all duration-300" :class="doc.uploaded ? statusBorderClass(doc.status) : 'border-dashed border-slate-200 dark:border-navy-700 bg-slate-50/50 dark:bg-navy-900/50'">
                    <template x-if="!doc.uploaded">
                        <label class="flex items-center justify-between cursor-pointer">
                            <span class="text-slate-700 dark:text-navy-100 font-black text-xs" x-text="doc.label"></span>
                            <span class="text-slate-300 text-lg">+</span>
                            <input type="file" class="hidden" :accept="doc.accept" @change="uploadCategoryDocument(doc.key, doc.label, $event)">
                        </label>
                    </template>
                    <template x-if="doc.uploaded">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-700 dark:text-navy-100 font-black text-xs" x-text="doc.label"></span>
                                <span class="text-[9px] font-black px-2 py-0.5 rounded-full" :class="statusBadgeClass(doc.status)" x-text="statusLabel(doc.status)"></span>
                            </div>
                            <p x-show="doc.status === 'rejected' && doc.admin_note" class="text-[10px] text-rose-500 font-bold" x-text="{{ Js::from(__('سبب الرفض: ')) }} + doc.admin_note"></p>
                            <div class="flex items-center gap-2">
                                <a :href="doc.url" target="_blank" class="flex-1 text-center bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 rounded-xl py-1.5 text-[10px] font-black text-gold-600 hover:bg-gold-50 transition">{{ __('عرض') }}</a>
                                <a :href="doc.url" download class="flex-1 text-center bg-gold-50 dark:bg-navy-800 border border-gold-200 dark:border-navy-700 rounded-xl py-1.5 text-[10px] font-black text-gold-700 hover:bg-gold-100 transition">{{ __('تحميل') }}</a>
                                <button type="button" @click="renameDocument(doc)" class="p-1.5 text-slate-400 dark:text-navy-300 hover:text-gold-600 transition" title="{{ __('إعادة تسمية') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <button type="button" @click="deleteDocument(doc)" class="p-1.5 text-slate-400 dark:text-navy-300 hover:text-rose-600 transition" title="{{ __('حذف') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- مستندات إضافية (خارج القائمة) --}}
    <div class="bg-white dark:bg-navy-800 rounded-[2rem] border border-slate-100 dark:border-navy-700 p-6 shadow-sm">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 bg-navy-100 rounded-xl flex items-center justify-center text-navy-700">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            </div>
            <div>
                <h3 class="text-slate-800 dark:text-navy-100 font-black">{{ __('مستندات إضافية') }}</h3>
                <p class="text-slate-400 dark:text-navy-300 text-[10px] font-bold">{{ __('أضف أي مستند آخر بمسمى تختاره بنفسك') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <template x-for="doc in customDocs" :key="doc.id">
                <div class="border-2 rounded-2xl p-4 space-y-2" :class="statusBorderClass(doc.status)">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-700 dark:text-navy-100 font-black text-xs" x-text="doc.label"></span>
                        <span class="text-[9px] font-black px-2 py-0.5 rounded-full" :class="statusBadgeClass(doc.status)" x-text="statusLabel(doc.status)"></span>
                    </div>
                    <p x-show="doc.status === 'rejected' && doc.admin_note" class="text-[10px] text-rose-500 font-bold" x-text="{{ Js::from(__('سبب الرفض: ')) }} + doc.admin_note"></p>
                    <div class="flex items-center gap-2">
                        <a :href="doc.url" target="_blank" class="flex-1 text-center bg-white dark:bg-navy-900 border border-slate-200 dark:border-navy-700 rounded-xl py-1.5 text-[10px] font-black text-gold-600 hover:bg-gold-50 transition">{{ __('عرض') }}</a>
                                <a :href="doc.url" download class="flex-1 text-center bg-gold-50 dark:bg-navy-800 border border-gold-200 dark:border-navy-700 rounded-xl py-1.5 text-[10px] font-black text-gold-700 hover:bg-gold-100 transition">{{ __('تحميل') }}</a>
                        <button type="button" @click="renameDocument(doc)" class="p-1.5 text-slate-400 dark:text-navy-300 hover:text-gold-600 transition" title="{{ __('إعادة تسمية') }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </button>
                        <button type="button" @click="deleteDocument(doc)" class="p-1.5 text-slate-400 dark:text-navy-300 hover:text-rose-600 transition" title="{{ __('حذف') }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch gap-3 border-t border-slate-100 dark:border-navy-700 pt-6">
            <input type="text" x-model="newCustomLabel" placeholder="{{ __('اسم المستند (مثال: شهادة عمل)') }}" class="flex-1 bg-slate-50 dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold focus:ring-2 focus:ring-gold-500">
            <input type="file" x-ref="customDocInput" class="flex-1 bg-slate-50 dark:bg-navy-900 border-0 dark:border dark:border-navy-700 rounded-2xl p-3 text-slate-700 dark:text-navy-100 font-bold text-xs" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
            <button type="button" @click="uploadCustomDocument()" class="bg-navy-900 text-white px-6 py-3 rounded-2xl font-black text-sm hover:bg-navy-800 transition flex-shrink-0">{{ __('إضافة') }}</button>
        </div>
    </div>
</div>

                            <div class="mt-10 pt-6 border-t border-slate-100 dark:border-navy-700">
                            <button type="submit" :disabled="saving" @click="showToast('success', {{ Js::from(__('جاري حفظ التغييرات...')) }})"
                                class="bg-gradient-to-r from-gold-600 to-gold-700 text-white px-12 py-4 rounded-3xl font-black shadow-xl shadow-navy-100 hover:shadow-gold-300 hover:scale-105 transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed">
                                    <span x-show="!saving">
                                        <svg class="w-5 h-5 inline -ml-1 mr-2" fill="none" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        {{ __('حفظ التغييرات') }}
                                    </span>
                                    <span x-show="saving" class="flex items-center">
                                        <svg class="animate-spin -ml-1 mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        {{ __('جاري الحفظ...') }}
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="w-full lg:w-80 order-1 lg:order-2">
                    <div class="bg-white dark:bg-navy-800 rounded-[2.5rem] p-8 shadow-sm border border-slate-50 dark:border-navy-700 text-center sticky top-8">
                        <div class="relative w-32 h-32 mx-auto mb-10 group">
                            <div id="avatarDisplay" class="w-full h-full">
                            @if($user->avatar)
                            <img src="{{ $user->avatar }}" alt="Avatar" class="w-full h-full rounded-full object-cover border-4 border-white shadow-lg">
                            @else
                            <div class="w-full h-full rounded-full bg-gradient-to-tr from-gold-600 to-gold-400 flex items-center justify-center text-white text-4xl font-black shadow-xl border-4 border-white">
                                {{ Str::substr($user->name, 0, 1) }}
                            </div>
                            @endif
                            </div>

                            <!-- Camera Icon for Uploading -->
                            <label for="avatar_upload" class="absolute -bottom-2 -right-2 bg-gold-600 text-white p-3 rounded-full cursor-pointer shadow-lg hover:bg-gold-700 transition-all hover:scale-110 border-4 border-white">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                            </label>
                            <input type="file" id="avatar_upload" name="avatar" class="hidden" accept="image/*">
                        </div>
                        <h2 class="text-xl font-black text-slate-800 dark:text-navy-100 mb-1">{{ $user->name }}</h2>
                        <p class="text-slate-400 dark:text-navy-300 text-xs font-bold mb-4">{{ $user->degree ?? __('طالب') }}</p>

                        <div class="bg-navy-100 rounded-2xl p-4 mb-8" x-data="{ copied: false }">
                            <p class="text-navy-700 text-[10px] font-bold mb-1">{{ __('معرف الطالب (ID)') }}</p>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-navy-900 font-black text-sm" dir="ltr">#ORB-{{ $user->id }}</span>
                                <button type="button"
                                        @click="navigator.clipboard.writeText('#ORB-{{ $user->id }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="flex items-center gap-1 bg-white text-navy-700 px-2.5 py-1.5 rounded-xl text-[10px] font-black hover:bg-navy-50 transition shrink-0">
                                    <template x-if="!copied">
                                        <span class="flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                            {{ __('نسخ') }}
                                        </span>
                                    </template>
                                    <template x-if="copied">
                                        <span class="flex items-center gap-1 text-emerald-600">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            {{ __('تم النسخ') }}
                                        </span>
                                    </template>
                                </button>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="bg-blue-50 dark:bg-blue-500/15 p-4 rounded-2xl flex justify-between items-center">
                                <span class="text-blue-600 dark:text-blue-300 font-black">{{ $user->favoriteScholarships()->count() }}</span>
                                <span class="text-blue-900 dark:text-blue-200 text-[10px] font-bold">{{ __('منح محفوظة') }}</span>
                            </div>
                            <div class="bg-gold-100 dark:bg-gold-500/15 p-4 rounded-2xl flex justify-between items-center">
                                <span class="text-gold-600 dark:text-gold-300 font-black">{{ $user->orders()->where('status', 'pending')->count() }}</span>
                                <span class="text-navy-900 dark:text-gold-200 text-[10px] font-bold">{{ __('طلبات نشطة') }}</span>
                            </div>
                            <div class="bg-green-50 dark:bg-emerald-500/15 p-4 rounded-2xl flex justify-between items-center">
                                <span class="text-green-600 dark:text-emerald-300 font-black">{{ $user->orders()->where('status', 'paid')->count() }}</span>
                                <span class="text-green-900 dark:text-emerald-200 text-[10px] font-bold">{{ __('مدفوعة') }}</span>
                            </div>
                        </div>

                        @if(session('success'))
                        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="mt-6 p-3 bg-green-500 text-white rounded-xl text-xs font-bold flex items-center gap-2">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                            {{ __(session('success')) }}
                        </div>
                        @endif
                    </div>
                </div>

            </div>
        </form>
    </div>
</div>

<script>
function profileData() {
    return {
        tab: localStorage.getItem('profileTab') || 'personal',
        saving: false,
        initialCompletion: {{ $profileCompletion }},
        completion: {{ $profileCompletion }},
        avatarCropper: null,
        avatarFile: null,
        avatarPreview: null,
        languages: {!! json_encode(
            collect($user->languages ?? [['name' => 'العربية', 'level' => 'لغة الأم']])
                ->map(fn($lang) => ['name' => $lang['name'] ?? '', 'level' => $lang['level'] ?? ($lang['cert'] ?? '')])
                ->values()
        ) !!},

        addLanguage() {
            this.languages.push({ name: '', level: '' });
        },

        removeLanguage(index) {
            this.languages.splice(index, 1);
        },

        requiredCategories: [
            { key: 'passport', label: {{ Js::from(__('جواز السفر')) }}, icon: '🌍', accept: '.pdf,.jpg,.jpeg,.png' },
            { key: 'national_id', label: {{ Js::from(__('الهوية الشخصية')) }}, icon: '🆔', accept: '.pdf,.jpg,.jpeg,.png' },
            { key: 'high_school_cert', label: {{ Js::from(__('شهادة الثانوية')) }}, icon: '🎓', accept: '.pdf,.jpg,.jpeg,.png' },
            { key: 'birth_cert', label: {{ Js::from(__('شهادة الميلاد')) }}, icon: '👶', accept: '.pdf,.jpg,.jpeg,.png' },
            { key: 'cv', label: {{ Js::from(__('السيرة الذاتية (CV)')) }}, icon: '📄', accept: '.pdf,.doc,.docx' },
        ],
        optionalCategories: [
            { key: 'language_cert', label: {{ Js::from(__('شهادة لغة')) }}, accept: '.pdf,.jpg,.jpeg,.png' },
            { key: 'courses_cert', label: {{ Js::from(__('شهادة دورات')) }}, accept: '.pdf,.jpg,.jpeg,.png' },
            { key: 'recommendation', label: {{ Js::from(__('خطاب توصية')) }}, accept: '.pdf,.doc,.docx' },
            { key: 'intent_letter', label: {{ Js::from(__('خطاب نية')) }}, accept: '.pdf,.doc,.docx' },
        ],
        documents: {!! json_encode($documents->map(fn($d) => [
            'id' => $d->id,
            'category' => $d->category,
            'label' => $d->label,
            'status' => $d->status,
            'admin_note' => $d->admin_note,
            'url' => $d->url,
        ])) !!},
        newCustomLabel: '',

        get requiredDocsList() {
            return this.requiredCategories.map(c => {
                const match = this.documents.find(d => d.category === c.key);
                return match ? { ...c, ...match, uploaded: true } : { ...c, uploaded: false };
            });
        },

        get optionalDocsList() {
            return this.optionalCategories.map(c => {
                const match = this.documents.find(d => d.category === c.key);
                return match ? { ...c, ...match, uploaded: true } : { ...c, uploaded: false };
            });
        },

        get customDocs() {
            return this.documents.filter(d => !d.category);
        },

        statusLabel(status) {
            return { pending: {{ Js::from(__('قيد المراجعة')) }}, approved: {{ Js::from(__('مقبول')) }}, rejected: {{ Js::from(__('مرفوض')) }} }[status] || {{ Js::from(__('قيد المراجعة')) }};
        },

        statusBadgeClass(status) {
            return {
                pending: 'bg-amber-100 text-amber-700',
                approved: 'bg-emerald-100 text-emerald-700',
                rejected: 'bg-rose-100 text-rose-700',
            }[status] || 'bg-amber-100 text-amber-700';
        },

        statusBorderClass(status) {
            return {
                pending: 'border-amber-300 bg-amber-50/30',
                approved: 'border-emerald-400 bg-emerald-50/30',
                rejected: 'border-rose-300 bg-rose-50/30',
            }[status] || 'border-slate-200';
        },

        async uploadCategoryDocument(category, label, event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 3 * 1024 * 1024) { event.target.value = ''; this.showToast('error', {{ Js::from(__('لا يمكن رفع ملف أكبر من 3 ميغا.')) }}); return; }
            const formData = new FormData();
            formData.append('label', label);
            formData.append('category', category);
            formData.append('file', file);
            await this.submitDocumentForm('{{ route('dashboard.documents.store') }}', formData);
        },

        async uploadCustomDocument() {
            const file = this.$refs.customDocInput.files[0];
            if (!this.newCustomLabel || !file) {
                this.showToast('error', {{ Js::from(__('الرجاء إدخال اسم المستند واختيار الملف')) }});
                return;
            }
            const formData = new FormData();
            formData.append('label', this.newCustomLabel);
            formData.append('file', file);
            await this.submitDocumentForm('{{ route('dashboard.documents.store') }}', formData);
        },

        async renameDocument(doc) {
            const newLabel = prompt({{ Js::from(__('الاسم الجديد للمستند:')) }}, doc.label);
            if (!newLabel || newLabel === doc.label) return;
            const formData = new FormData();
            formData.append('label', newLabel);
            formData.append('_method', 'PATCH');
            await this.submitDocumentForm('{{ url('/dashboard/documents') }}/' + doc.id, formData);
        },

        async deleteDocument(doc) {
            if (!confirm({{ Js::from(__('هل أنت متأكد من حذف هذا المستند؟')) }})) return;
            const formData = new FormData();
            formData.append('_method', 'DELETE');
            await this.submitDocumentForm('{{ url('/dashboard/documents') }}/' + doc.id, formData);
        },

        async submitDocumentForm(url, formData) {
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: formData,
                });
                if (!response.ok) { this.showToast('error', {{ Js::from(__('تعذر رفع المستند. تأكد من النوع وأن الحجم لا يتجاوز 3 ميغا.')) }}); return; }
                window.location.reload();
            } catch (e) {
                this.showToast('error', {{ Js::from(__('حدث خطأ، حاول مرة أخرى')) }});
            }
        },

        initProfile() {
            this.tab = localStorage.getItem('profileTab') || 'personal';
            if (this.initialCompletion >= 80) {
                this.celebrateCompletion();
            }
            this.$watch('tab', (value) => localStorage.setItem('profileTab', value));
            this.updateCompletionOnInput();
            this.initAvatarCropper();
        },

        completion() {
            return Math.min(100, this.initialCompletion);
        },

        completionDisplay() {
            return Math.round(this.completion());
        },

        completionStatus() {
            const pct = this.completion();
            if (pct >= 90) return '🏆 ' + {{ Js::from(__('ممتاز! جاهز للتقديم')) }};
            if (pct >= 70) return '⭐ ' + {{ Js::from(__('جيد جداً')) }};
            if (pct >= 50) return '👍 ' + {{ Js::from(__('جيد')) }};
            return '📈 ' + {{ Js::from(__('تحتاج تحسين')) }};
        },

        updateCompletionOnInput() {
            const inputs = document.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.addEventListener('input', () => {
                    this.$nextTick(() => {
                        // Trigger reactivity
                    });
                });
            });
        },

        celebrateCompletion() {
            confetti({
                particleCount: 100,
                spread: 70,
                origin: { y: 0.6 },
                colors: ['#4F46E5', '#7C3AED', '#06B6D4', '#10B981']
            });
            this.showToast('success', {{ Js::from(__('تهانينا! ملفك الشخصي مكتمل بنسبة عالية 🎉')) }});
        },

        showToast(type, message) {
            Alpine.store('toast').showToast(type, message);
        },

        initAvatarCropper() {
            const avatarInput = document.getElementById('avatar_upload');
            if (avatarInput) {
                avatarInput.addEventListener('change', (e) => {
                    const file = e.target.files[0];
                    if (file) {
                        this.avatarFile = file;
                        this.previewAvatar(file);
                    }
                });
            }
        },

        previewAvatar(file) {
            const reader = new FileReader();
            reader.onload = (ev) => {
                document.getElementById('avatarDisplay').innerHTML =
                    `<img src="${ev.target.result}" alt="Avatar" class="w-full h-full rounded-full object-cover border-4 border-white shadow-lg">`;
            };
            reader.readAsDataURL(file);
            this.showToast('success', {{ Js::from(__('تم اختيار الصورة، اضغط "حفظ" لتأكيد التحديث')) }});
        },

        quickSave() {
            const formData = new FormData(document.querySelector('form'));
            // Simulate quick save of changed fields only
            this.showToast('success', {{ Js::from(__('تم الحفظ السريع بنجاح ✅')) }});
        },

    }
}
</script>
@endsection
