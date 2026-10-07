<?php

namespace App\Http\Controllers;

use App\Models\AccountVerificationRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

class AccountVerificationController extends Controller
{
    public function request(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'student', 403);
        $completion = max(0, min(100, (int) Setting::get('verification_min_completion', 100)));
        $seconds = max(0, (int) Setting::get('verification_min_seconds', 36000));
        if ($user->calculateProfileCompletion() < $completion || (int) $user->total_time_spent_seconds < $seconds) {
            return back()->withErrors(['verification' => __('لم تستوفِ شروط التوثيق بعد.')]);
        }
        abort_if($user->account_verified_at, 422);
        $record = AccountVerificationRequest::firstOrCreate(['user_id' => $user->id]);
        if ($record->status !== 'pending') {
            $record->update(['status' => 'pending', 'review_note' => null, 'reviewed_at' => null, 'reviewed_by' => null]);
        }

        return back()->with('success', __('تم إرسال طلب التوثيق للمراجعة'));
    }

    public function index()
    {
        $requests = AccountVerificationRequest::with('student')->latest('updated_at')->paginate(20);

        return view('admin.verifications', compact('requests'));
    }

    public function review(Request $request, User $student)
    {
        abort_unless($student->role === 'student', 404);
        $data = $request->validate(['status' => 'required|in:approved,rejected,revoked', 'review_note' => 'nullable|string|max:2000']);
        \DB::transaction(function () use ($student, $data) {
            AccountVerificationRequest::updateOrCreate(['user_id' => $student->id], $data + ['reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
            $student->forceFill(['account_verified_at' => $data['status'] === 'approved' ? now() : null])->save();
        });
        if ($request->boolean('phone_confirmed') && filled($student->phone)) {
            $student->forceFill(['phone_verified_at' => now()])->save();
        }

        return back()->with('success', __('تم تحديث توثيق الحساب'));
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'verification_min_seconds' => 'required|integer|min:0|max:31536000',
            'verification_min_completion' => 'required|integer|min:0|max:100',
            'verification_extra_requirements' => 'nullable|string|max:5000',
        ]);
        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }

        return back()->with('success', __('تم حفظ شروط التوثيق'));
    }
}
