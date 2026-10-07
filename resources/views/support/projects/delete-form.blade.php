@if(auth()->user()->isSuperAdmin())
<details class="bg-white border rounded-2xl p-6 mt-6">
    <summary class="font-black text-rose-600">{{ __('Permanently delete project') }}</summary>
    <form method="POST" action="{{ route('admin.projects.destroy', $application) }}" class="orbit-form-grid mt-5">@csrf @method('DELETE')
        <p class="orbit-full text-rose-600">{{ __('This removes the project and its private attachments. Archive to keep its history.') }}</p>
        <label>{{ __('اكتب اسم المشروع للتأكيد') }}<input name="confirmation" required autocomplete="off"></label>
        <label>{{ __('كلمة المرور') }}<input type="password" name="password" required autocomplete="current-password"></label>
        <label class="orbit-full">{{ __('سبب القرار') }}<textarea name="reason" required maxlength="2000"></textarea></label>
        <button class="text-rose-600">{{ __('حذف') }}</button>
    </form>
</details>
@endif
