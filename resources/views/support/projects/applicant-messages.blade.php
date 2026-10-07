@php($applicantMessages = \Illuminate\Support\Facades\DB::table('project_applicant_messages')->where('application_id', $application->id)->orderBy('id')->get())
@if($applicantMessages->isNotEmpty())
    <section class="bg-white border rounded-2xl p-6 space-y-4">
        <h2 class="font-bold text-xl">{{ __('Applicant information received') }}</h2>
        @foreach($applicantMessages as $message)
            <article class="border-b py-3"><p class="whitespace-pre-line">{{ $message->body }}</p><time><bdi>{{ $message->created_at }}</bdi></time></article>
        @endforeach
    </section>
@endif
