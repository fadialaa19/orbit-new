@extends('layouts.staff')
@section('title', __('بيانات الطالب للمهمة'))
@section('content')
<div class="orbit-ui">
<div class="max-w-4xl mx-auto p-6 space-y-6">
    <h1 class="text-2xl font-black">{{ $student->name }} <span dir="ltr">#{{ $student->id }}</span></h1>
    <p>{{ __('صلاحية الوصول مرتبطة بهذه المهمة وتنتهي عند اعتمادها أو إعادة تعيينها.') }}</p>
    @if($errors->any())<p role="alert" class="text-rose-600">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ route('staff.tasks.student.update', $task) }}" class="grid sm:grid-cols-2 gap-4">
        @csrf @method('PUT')
        @foreach(['name', 'name_en', 'phone', 'country', 'city', 'bio', 'national_id', 'passport_number', 'passport_country', 'passport_expiry', 'high_school_name', 'high_school_country', 'high_school_year', 'high_school_gpa', 'high_school_branch'] as $field)
            <label class="block">{{ __(str_replace('_', ' ', $field)) }}<input name="{{ $field }}" value="{{ old($field, $student->$field) }}" @readonly(!$task->can_edit_student) class="block w-full border p-3 rounded-xl"></label>
        @endforeach
        @if($task->can_edit_student)<button class="bg-gold-600 text-white rounded-xl p-3">{{ __('حفظ') }}</button>@endif
    </form>
    @if($task->can_upload_student_documents)
        <p>{{ __('Student documents are available only during this task.') }}</p>
        <form method="POST" action="{{ route('staff.tasks.student.upload', $task) }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <input name="label" required placeholder="{{ __('اسم المستند') }}" class="border rounded-xl p-3">
            <select name="category" class="border rounded-xl p-3">@foreach(['passport', 'national_id', 'high_school_cert', 'birth_cert', 'cv', 'language_cert', 'courses_cert', 'recommendation', 'intent_letter'] as $key)<option value="{{ $key }}">{{ $key }}</option>@endforeach</select>
            <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
            <button class="bg-gold-600 text-white rounded-xl p-3">{{ __('رفع مستند') }}</button>
        </form>
    @endif
    <section class="space-y-3">@foreach($student->documents()->get() as $document)<a href="{{ route('staff.tasks.student.documents.download', [$task,$document]) }}" class="block text-gold-600">{{ $document->label }}</a>@endforeach</section>
</div>
</div>
@endsection
