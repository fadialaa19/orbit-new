<section class="space-y-3">
<p>{{ __('Template placeholders') }}: <bdi dir="ltr">{reference}, {name}, {project}, {resume_url}, {status}, {status_url}</bdi></p>
@foreach(['confirmation_subject'=>'Confirmation email subject','confirmation_body'=>'Confirmation email body','draft_email_body'=>'Draft email body'] as $key=>$label)<label class="block">{{ __($label) }}<textarea name="{{ $key }}" maxlength="{{ $key==='confirmation_subject'?200:5000 }}" class="block w-full border p-3 rounded-xl">{{ $options[$key] ?? '' }}</textarea></label>@endforeach
</section>
