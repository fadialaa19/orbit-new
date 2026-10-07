<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffTask;
use App\Models\StudentDocument;
use App\Models\User;
use App\Services\PrivateSupportStorage;
use App\Services\XpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TaskStudentController extends Controller
{
    private function student(StaffTask $task): User
    {
        abort_unless((int) $task->assigned_to === (int) Auth::guard('staff')->id(), 403);
        abort_unless(in_array($task->status, ['pending', 'in_progress', 'submitted'], true) && $task->student_id, 403);

        return User::students()->findOrFail($task->student_id);
    }

    public function grant(Request $request, StaffTask $task)
    {
        abort_unless(Auth::guard('web')->user()?->isSuperAdmin(), 403);
        $data = $request->validate(['student_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'student')]]);
        $previousStudent = $task->student_id;
        $task->update($data + [
            'can_edit_student' => $request->boolean('can_edit_student'),
            'can_upload_student_documents' => $request->boolean('can_upload_student_documents'),
        ]);
        foreach (array_unique(array_filter([$previousStudent, $task->student_id])) as $studentId) {
            \DB::table('student_access_events')->insert(['student_id' => $studentId, 'task_id' => $task->id, 'actor_id' => Auth::guard('web')->id(), 'actor_guard' => 'web', 'action' => (int) $studentId === (int) $task->student_id ? 'task_access_configured' : 'task_access_revoked', 'created_at' => now()]);
        }

        return back()->with('success', __('تم حفظ صلاحيات الطالب لهذه المهمة فقط'));
    }

    public function show(StaffTask $task)
    {
        $student = $this->student($task);
        $this->log($task, 'viewed');

        return view('staff.tasks.student', compact('student', 'task'));
    }

    public function update(Request $request, StaffTask $task)
    {
        $student = $this->student($task);
        abort_unless($task->can_edit_student, 403);
        $data = $request->validate([
            'name' => 'required|string|max:255', 'name_en' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20', 'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100', 'bio' => 'nullable|string|max:2000',
            'national_id' => 'nullable|string|max:50', 'passport_number' => 'nullable|string|max:50',
            'passport_country' => 'nullable|string|max:100', 'passport_expiry' => 'nullable|date',
            'high_school_name' => 'nullable|string|max:200', 'high_school_country' => 'nullable|string|max:100',
            'high_school_year' => 'nullable|integer|min:1950|max:2100', 'high_school_gpa' => 'nullable|numeric|min:0|max:100',
            'high_school_branch' => 'nullable|string|max:100',
        ]);
        if (array_key_exists('phone', $data) && $data['phone'] !== $student->phone) {
            $student->forceFill(['phone_verified_at' => null])->save();
        }
        $student->update($data);
        $this->log($task, 'profile_updated');
        $student->update(['profile_completion' => $student->calculateProfileCompletion()]);
        app(XpService::class)->checkReferralReward($student);

        return back()->with('success', __('تم تحديث بيانات الطالب'));
    }

    public function upload(Request $request, StaffTask $task)
    {
        $student = $this->student($task);
        abort_unless($task->can_upload_student_documents, 403);
        $data = $request->validate([
            'label' => 'required|string|max:100',
            'category' => 'required|in:passport,national_id,high_school_cert,birth_cert,cv,language_cert,courses_cert,recommendation,intent_letter',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:3072',
        ]);
        $student->documents()->create([
            'label' => $data['label'], 'category' => $data['category'],
            'file_path' => PrivateSupportStorage::disk()->putFile('private/student-documents', $request->file('file')), 'storage_disk' => 'support_private', 'status' => 'pending',
        ]);
        $this->log($task, 'document_uploaded');
        $student->update(['profile_completion' => $student->calculateProfileCompletion()]);
        app(XpService::class)->checkReferralReward($student);

        return back()->with('success', __('تم رفع المستند بنجاح'));
    }

    private function log(StaffTask $task, string $action, ?int $document = null): void
    {
        \DB::table('student_access_events')->insert(['student_id' => $task->student_id, 'task_id' => $task->id, 'actor_id' => Auth::guard('staff')->id(), 'actor_guard' => 'staff', 'action' => $action, 'document_id' => $document, 'created_at' => now()]);
    }

    public function download(StaffTask $task, StudentDocument $document)
    {
        $student = $this->student($task);
        abort_unless((int) $document->user_id === (int) $student->id, 404);
        $this->log($task, 'document_downloaded', $document->id);

        return $document->disk()->download($document->file_path, 'document.'.pathinfo($document->file_path, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store']);
    }
}
