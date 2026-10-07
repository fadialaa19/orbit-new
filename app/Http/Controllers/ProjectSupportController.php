<?php

namespace App\Http\Controllers;

use App\Jobs\SendProjectEmail;
use App\Models\ProjectApplication;
use App\Models\SupportModuleSetting;
use App\Services\PrivateSupportStorage;
use App\Services\SupportNotices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectSupportController extends Controller
{
    public static function isOpen(array $options): bool
    {
        if (DB::table('project_application_rounds')->exists() && ! DB::table('project_application_rounds')->where('is_active', true)->where(fn ($q) => $q->whereNull('opens_at')->orWhere('opens_at', '<=', now()))->where(fn ($q) => $q->whereNull('closes_at')->orWhere('closes_at', '>', now()))->exists()) {
            return false;
        }

        return $options['enabled'] && $options['applications_open']
            && (! $options['opens_at'] || now()->gte($options['opens_at']))
            && (! $options['closes_at'] || now()->lt($options['closes_at']));
    }

    public function index(Request $request, ?string $token = null)
    {
        $options = SupportModuleSetting::options('projects');
        $application = $token ? $this->draft($token) : new ProjectApplication;
        $round = $request->filled('round_slug') ? DB::table('project_application_rounds')->where('slug', $request->input('round_slug'))->firstOrFail() : ($application->round_id ? DB::table('project_application_rounds')->find($application->round_id) : null);
        if ($round && (! $round->is_active || ($round->opens_at && now()->lt($round->opens_at)) || ($round->closes_at && now()->gte($round->closes_at)))) {
            $options['applications_open'] = false;
        }
        $submissionKey = $application->submission_key ?: (string) Str::uuid();

        return view('support.projects.public', compact('options', 'application', 'token', 'submissionKey', 'round'));
    }

    public function round(Request $request, string $slug)
    {
        $request->merge(['round_slug' => $slug]);

        return $this->index($request);
    }

    private function draft(string $token): ProjectApplication
    {
        return ProjectApplication::where('draft_token_hash', hash('sha256', $token))->where('status', 'draft')->where('draft_expires_at', '>', now())->firstOrFail();
    }

    private function rules(array $options, bool $draft): array
    {
        $required = $draft ? 'nullable' : 'required';

        $rules = [
            'round_id' => 'nullable|integer|exists:project_application_rounds,id', 'submission_key' => 'required|uuid', 'draft_token' => 'nullable|string|max:100',
            'applicant_name' => "$required|string|max:255", 'email' => 'required|email|max:255',
            'phone' => "$required|string|max:30", 'country' => "$required|string|max:100", 'city' => 'nullable|string|max:100',
            'preferred_contact' => 'nullable|in:email,whatsapp,phone', 'project_name' => "$required|string|max:255",
            'sector' => [$required, Rule::in($options['sectors'])], 'stage' => [$required, Rule::in($options['stages'])],
            'team_size' => 'nullable|integer|min:1|max:100000', 'start_year' => 'nullable|integer|min:1900|max:2100',
            'description' => "$required|string|max:5000", 'problem' => "$required|string|max:5000", 'target_audience' => "$required|string|max:3000",
            'links' => 'nullable|array', 'links.*' => 'nullable|url:http,https|max:1000',
            'traction' => 'nullable|array', 'traction.*' => 'nullable|string|max:2000',
            'requested_support' => "$required|array|min:1|max:20", 'requested_support.*' => [Rule::in($options['support_types'])],
            'why_orbit' => "$required|string|max:3000", 'desired_outcome' => "$required|string|max:3000",
            'success_metric' => "$required|string|max:3000", 'main_challenge' => "$required|string|max:3000",
            'referral_source' => 'nullable|string|max:100', 'showcase_contact_consent' => 'nullable|boolean',
            'consent' => $draft ? 'nullable' : 'accepted', 'privacy_consent' => $draft ? 'nullable' : 'accepted',
            'attachments' => 'nullable|array|max:8', 'attachments.*' => 'file|mimes:'.implode(',', $options['upload_extensions']).'|max:'.min(3072, $options['max_upload_kb']),
            'website_fax' => 'prohibited',
        ];
        foreach (['applicant_name', 'phone', 'country', 'project_name', 'sector', 'stage', 'description', 'problem', 'target_audience', 'requested_support', 'why_orbit', 'desired_outcome', 'success_metric', 'main_challenge'] as $field) {
            $level = ! $draft && in_array($field, $options['required_fields'], true) ? 'required' : 'nullable';
            if (is_array($rules[$field])) {
                $rules[$field][0] = $level;
            } else {
                $rules[$field] = preg_replace('/^(required|nullable)/', $level, $rules[$field]);
            }
        }

        return $rules;
    }

    public function store(Request $request)
    {
        $options = SupportModuleSetting::options('projects');
        abort_unless(self::isOpen($options), 403, __('طلبات دعم المشاريع مغلقة حالياً.'));
        $isDraft = $request->input('action') === 'draft';
        $data = $request->validate($this->rules($options, $isDraft));
        $token = $request->input('draft_token');
        $application = $token ? $this->draft($token) : null;
        if (! $application && ProjectApplication::where('submission_key', $data['submission_key'])->exists()) {
            return back()->with('success', __('سبق استلام هذا الطلب.'));
        }
        $roundId = $application?->round_id ?? ($data['round_id'] ?? null);
        $openRounds = DB::table('project_application_rounds')->where('is_active', true)->where(fn ($q) => $q->whereNull('opens_at')->orWhere('opens_at', '<=', now()))->where(fn ($q) => $q->whereNull('closes_at')->orWhere('closes_at', '>', now()));
        if ($roundId) {
            abort_unless((clone $openRounds)->where('id', $roundId)->exists(), 403, __('طلبات دعم المشاريع مغلقة حالياً.'));
        }
        $data['round_id'] = $roundId ?? $openRounds->latest('id')->value('id');
        abort_if(! $data['round_id'] && DB::table('project_application_rounds')->exists(), 403, __('طلبات دعم المشاريع مغلقة حالياً.'));
        $newToken = $isDraft && ! $token ? Str::random(64) : $token;
        unset($data['draft_token'], $data['attachments'], $data['consent'], $data['privacy_consent'], $data['website_fax']);
        $paths = [];
        try {
            $application = DB::transaction(function () use ($request, $data, $application, $isDraft, $newToken, &$paths) {
                $values = $data + [
                    'reference' => 'ORB-P-'.now()->year.'-'.strtoupper(Str::random(12)), 'user_id' => $request->user()?->id,
                    'round_id' => DB::table('project_application_rounds')->where('is_active', true)->where(fn ($q) => $q->whereNull('opens_at')->orWhere('opens_at', '<=', now()))->where(fn ($q) => $q->whereNull('closes_at')->orWhere('closes_at', '>', now()))->latest('id')->value('id'),
                ];
                $values['status'] = $isDraft ? 'draft' : 'new';
                if (! $application && ! $values['round_id']) {
                    DB::table('project_application_rounds')->insertOrIgnore(['slug' => 'general-intake', 'name' => 'General intake', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
                    $values['round_id'] = DB::table('project_application_rounds')->where('slug', 'general-intake')->value('id');
                }
                $values['showcase_contact_consent'] = $request->boolean('showcase_contact_consent');
                $values['submitted_at'] = $isDraft ? null : now();
                $values['consented_at'] = $isDraft ? null : now();
                $values['draft_token_hash'] = $isDraft ? hash('sha256', $newToken) : null;
                $values['draft_expires_at'] = $isDraft ? now()->addDays(14) : null;
                if ($application) {
                    $application = ProjectApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
                    abort_unless($application->status === 'draft' && $application->draft_expires_at?->isFuture() && hash_equals((string) $application->draft_token_hash, hash('sha256', (string) $newToken)), 404);
                    abort_if($application->attachments()->count() + count($request->file('attachments', [])) > 8, 422);
                    unset($values['reference'], $values['user_id'], $values['round_id'], $values['submission_key']);
                    $application->update($values);
                } else {
                    $application = ProjectApplication::create($values);
                }
                foreach ($request->file('attachments', []) as $file) {
                    $path = PrivateSupportStorage::disk()->putFile('private/project-support/'.$application->id, $file);
                    if (! $path) {
                        throw new \RuntimeException('Attachment storage failed');
                    }
                    $paths[] = $path;
                    $application->attachments()->create(['original_name' => $file->getClientOriginalName(), 'storage_path' => $path, 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()]);
                }
                $application->events()->create(['user_id' => $request->user()?->id, 'event' => $isDraft ? 'draft_saved' : 'submitted']);

                return $application;
            });
        } catch (\Throwable $exception) {
            foreach ($paths as $path) {
                PrivateSupportStorage::disk()->delete($path);
            }
            throw $exception;
        }
        $emailText = $isDraft
            ? __('رابط آمن لاستكمال طلبك خلال 14 يوماً:').' '.route('support.projects.resume', $newToken)
            : __('تم استلام طلب دعم مشروعك. تقديم الطلب لا يضمن القبول أو التمويل.').' '.$application->reference;
        $template = $options[$isDraft ? 'draft_email_body' : 'confirmation_body'] ?? null;
        $tokens = ['{reference}' => $application->reference, '{name}' => $application->applicant_name ?? '', '{project}' => $application->project_name ?? '', '{resume_url}' => $isDraft ? route('support.projects.resume', $newToken) : ''];
        if (filled($template)) {
            $emailText = strtr($template, $tokens);
        }
        $subject = preg_replace('/[\r\n]+/', ' ', strtr($options['confirmation_subject'] ?? 'Orbit — {reference}', $tokens));
        if (! $isDraft) {
            $emailText .= "\n".__('Follow your project application').': '.ProjectApplicantController::statusUrl($application);
        }
        SendProjectEmail::dispatch($application->id, $subject, $emailText)->onConnection('database');
        if ($isDraft) {
            return redirect()->route('support.projects.resume', $newToken)->with('success', __('تم حفظ المسودة. يمكنك استكمالها من الرابط الآمن.'));
        }
        SupportNotices::managers('project-support', __('New project application'), $application->reference, route('admin.projects.show', $application));

        return redirect()->route('support.projects.index')->with('success', __('تم استلام طلبك برقم').' '.$application->reference);
    }
}
