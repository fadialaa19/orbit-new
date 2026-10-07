<details class="border rounded-2xl p-5">
    <summary class="font-black">{{ __('Form and workflow configuration') }}</summary>
    <div class="orbit-form-grid mt-5">
        @foreach(['statuses'=>'الحالات', 'priorities'=>'الأولويات', 'tags'=>'الوسوم'] as $key=>$label)<label>{{ __($label) }}<textarea name="{{ $key }}_text" rows="5">{{ implode("\n", $options[$key]) }}</textarea></label>@endforeach
        <label>{{ __('Maximum attachment size (KB)') }}<input name="max_upload_kb" type="number" min="1" max="3072" required value="{{ $options['max_upload_kb'] }}"></label>
        <fieldset class="orbit-full"><legend>{{ __('Allowed file types') }}</legend><div class="flex flex-wrap gap-4">@foreach(['pdf','ppt','pptx','doc','docx','jpg','jpeg','png','webp'] as $extension)<label><input type="checkbox" name="upload_extensions[]" value="{{ $extension }}" @checked(in_array($extension, $options['upload_extensions']))>{{ strtoupper($extension) }}</label>@endforeach</div></fieldset>
        <fieldset class="orbit-full"><legend>{{ __('Required form fields') }}</legend><input type="hidden" name="configure_required_fields" value="1"><div class="grid sm:grid-cols-2 gap-3">
            @foreach(['applicant_name'=>'الاسم الكامل','phone'=>'الهاتف / واتساب','country'=>'الدولة','project_name'=>'اسم المشروع','sector'=>'المجال','stage'=>'مرحلة المشروع','description'=>'وصف المشروع','problem'=>'ما المشكلة التي يحلها؟','target_audience'=>'الفئة المستهدفة','requested_support'=>'أنواع الدعم المطلوبة','why_orbit'=>'كيف يمكن أن تساعدك Orbit؟','desired_outcome'=>'ما أهم هدف تريد تحقيقه؟','success_metric'=>'ما النتيجة التي تعتبرها نجاحاً خلال 3–6 أشهر؟','main_challenge'=>'ما أكبر تحدٍ تواجهه؟'] as $field=>$label)<label><input type="checkbox" name="required_fields[]" value="{{ $field }}" @checked(in_array($field,$options['required_fields']))>{{ __($label) }}</label>@endforeach
        </div></fieldset>
        @foreach(['information_email_body'=>'More information email template','accepted_email_body'=>'Acceptance email template','rejected_email_body'=>'Rejection email template'] as $key=>$label)<label class="orbit-full">{{ __($label) }}<textarea name="{{ $key }}" rows="4">{{ $options[$key] ?? '' }}</textarea></label>@endforeach
    </div>
</details>
