<?php

namespace App\Http\Controllers;

use App\Jobs\SendProjectEmail;
use App\Models\ProjectApplication;
use App\Services\SupportNotices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class ProjectApplicantController extends Controller
{
    public static function statusUrl(ProjectApplication $application): string
    {
        return URL::temporarySignedRoute('support.projects.status', now()->addDays(7), ['application' => $application->reference]);
    }

    public function access()
    {
        return response()->view('support.projects.status-access')->header('Cache-Control', 'private, no-store');
    }

    public function sendLink(Request $request)
    {
        $data = $request->validate(['reference' => 'required|string|max:100', 'email' => 'required|email|max:255']);
        $application = ProjectApplication::where('reference', $data['reference'])->where('email', $data['email'])->whereNotIn('status', ['draft', 'merged'])->first();
        if ($application) {
            SendProjectEmail::dispatch($application->id, __('Your project application status'), __('Follow your project application through this private link. It expires in seven days.').' '.self::statusUrl($application))->onConnection('database');
        }

        return back()->with('success', __('If the details match an application, a private status link will be sent to its email address.'));
    }

    public function show(Request $request, string $application)
    {
        $record = ProjectApplication::where('reference', $application)->whereNotIn('status', ['draft', 'merged'])->firstOrFail();
        $publicStatus = match ($record->status) {
            'new' => 'Application received', 'needs_information' => 'More information needed', 'accepted', 'rejected' => 'Decision made', default => 'Application under review'
        };
        $messages = DB::table('project_applicant_messages')->where('application_id', $record->id)->orderBy('id')->get();
        $replyUrl = URL::temporarySignedRoute('support.projects.status.reply', now()->addMinutes(30), ['application' => $record->reference]);

        return response()->view('support.projects.applicant-status', compact('record', 'messages', 'replyUrl', 'publicStatus'))->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function reply(Request $request, string $application)
    {
        $data = $request->validate(['body' => 'required|string|max:5000']);
        $record = ProjectApplication::where('reference', $application)->where('status', 'needs_information')->firstOrFail();
        DB::transaction(function () use ($record, $data) {
            $record = ProjectApplication::whereKey($record->id)->lockForUpdate()->firstOrFail();
            abort_unless($record->status === 'needs_information', 422);
            DB::table('project_applicant_messages')->insert(['application_id' => $record->id, 'body' => $data['body'], 'created_at' => now()]);
            $record->events()->create(['event' => 'applicant_reply_received']);
        });
        SupportNotices::managers('project-support', __('Applicant information received'), $record->reference, route('admin.projects.show', $record));

        return redirect(self::statusUrl($record))->with('success', __('Your additional information has been sent to the review team.'));
    }
}
