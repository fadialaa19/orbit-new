<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScholarshipProcessController extends Controller
{
    public function request(Request $request, Scholarship $scholarship)
    {
        abort_unless($scholarship->process_enabled && $request->user()->role === 'student', 403);
        DB::table('scholarship_process_access')->insertOrIgnore([
            'scholarship_id' => $scholarship->id, 'user_id' => $request->user()->id,
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('scholarship_process_access')->where('scholarship_id', $scholarship->id)->where('user_id', $request->user()->id)->where('status', 'revoked')->update(['status' => 'pending', 'updated_at' => now()]);

        return back()->with('success', __('تم إرسال طلب الوصول لآلية التقديم للمراجعة'));
    }

    public function index(Scholarship $scholarship)
    {
        $requests = DB::table('scholarship_process_access')->join('users', 'users.id', '=', 'scholarship_process_access.user_id')
            ->where('scholarship_id', $scholarship->id)->select('scholarship_process_access.*', 'users.name')->get();

        return view('admin.scholarship-process', compact('scholarship', 'requests'));
    }

    public function update(Request $request, Scholarship $scholarship)
    {
        $data = $request->validate([
            'process_price' => 'required|numeric|min:0|max:99999999',
            'process_locked_message' => 'nullable|string|max:2000',
            'application_process' => 'nullable|string|max:50000',
        ]);
        $scholarship->update($data + ['process_enabled' => $request->boolean('process_enabled')]);

        return back()->with('success', __('تم حفظ آلية التقديم'));
    }

    public function grant(Request $request, Scholarship $scholarship, User $student)
    {
        abort_unless($student->role === 'student', 404);
        $data = $request->validate(['status' => 'required|in:granted,revoked']);
        DB::table('scholarship_process_access')->updateOrInsert(['scholarship_id' => $scholarship->id, 'user_id' => $student->id], $data + ['granted_by' => auth()->id(), 'updated_at' => now(), 'created_at' => now()]);

        return back()->with('success', __('تم تحديث صلاحية الوصول'));
    }
}
