<fieldset class="grid sm:grid-cols-2 gap-3 border rounded-xl p-4">
    <legend class="text-sm font-bold px-2">{{ __('تأكيد العملية المالية') }}</legend>
    <label>{{ __('كلمة المرور الحالية') }}<input type="password" name="current_password" autocomplete="current-password" required class="block w-full border rounded-xl p-3"></label>
    <label>{{ __('رمز المصادقة الثنائية') }}<input name="totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required class="block w-full border rounded-xl p-3" dir="ltr"></label>
</fieldset>
