<details class="border border-slate-200 rounded-xl p-4 space-y-3">
    <summary class="font-bold text-sm">{{ __('Confirm permission changes with your password and authenticator') }}</summary>
    <p class="text-sm">{{ __('Required when granting or changing administrator permissions.') }} <a class="text-gold-600" href="{{ route('admin.funds.security') }}">{{ __('المصادقة الثنائية') }}</a></p>
    <label class="block">{{ __('كلمة المرور الحالية') }}<input type="password" name="current_password" autocomplete="current-password" class="block w-full border rounded-xl p-3"></label>
    <label class="block">{{ __('رمز المصادقة الثنائية') }}<input name="totp_code" pattern="[0-9]{6}" maxlength="6" inputmode="numeric" autocomplete="one-time-code" class="block w-full border rounded-xl p-3" dir="ltr"></label>
</details>
