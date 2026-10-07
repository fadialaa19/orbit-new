<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminStaffController extends Controller
{
    public function index()
    {
        $staffMembers = StaffMember::with('linkedAdmin')->latest()->get();
        $admins = User::whereIn('role', ['super_admin', 'scholarship_admin', 'support_admin'])->where('is_hidden', false)->orderBy('name')->get();

        return view('admin.staff', compact('staffMembers', 'admins'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:staff_members,email',
            'password' => 'required|string|min:6',
            'job_title' => 'nullable|string|max:255',
            'staff_role' => 'required|in:employee,manager,monitor',
            'linked_admin_user_id' => 'nullable|exists:users,id|unique:staff_members,linked_admin_user_id',
            'balance' => 'nullable|numeric|min:0|max:99999999.99',
        ]);

        StaffMember::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'job_title' => $validated['job_title'] ?? null,
            'staff_role' => $validated['staff_role'],
            'status' => 'active',
            'linked_admin_user_id' => $validated['linked_admin_user_id'] ?? null,
            'show_on_site' => $request->boolean('show_on_site'),
            'can_access_archive' => $request->boolean('can_access_archive'),
            'can_access_tickets' => $request->boolean('can_access_tickets'),
            'balance' => $validated['balance'] ?? 0,
        ]);

        return redirect()->route('admin.staff.index')->with('success', __('تم إضافة الموظف بنجاح'));
    }

    public function update(Request $request, StaffMember $staff)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:staff_members,email,' . $staff->id,
            'password' => 'nullable|string|min:6',
            'job_title' => 'nullable|string|max:255',
            'staff_role' => 'required|in:employee,manager,monitor',
            'status' => 'required|in:active,inactive',
            'linked_admin_user_id' => 'nullable|exists:users,id|unique:staff_members,linked_admin_user_id,' . $staff->id,
            'balance' => 'nullable|numeric|min:0|max:99999999.99',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'job_title' => $validated['job_title'] ?? null,
            'staff_role' => $validated['staff_role'],
            'status' => $validated['status'],
            'linked_admin_user_id' => $validated['linked_admin_user_id'] ?? null,
            'show_on_site' => $request->boolean('show_on_site'),
            'can_access_archive' => $request->boolean('can_access_archive'),
            'can_access_tickets' => $request->boolean('can_access_tickets'),
            'balance' => $validated['balance'] ?? 0,
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $staff->update($data);

        return redirect()->route('admin.staff.index')->with('success', __('تم تحديث بيانات الموظف بنجاح'));
    }

    public function destroy(StaffMember $staff)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403);
        $staff->delete();

        return redirect()->route('admin.staff.index')->with('success', __('تم حذف الموظف بنجاح'));
    }

    /**
     * تقرير CSV بكل المهام المسعّرة لموظف معيّن (اللي إلها service_price)،
     * للمطابقة لو صار خلاف حول المبلغ المستحق - نفس نمط تصدير تقارير الطلاب.
     */
    public function exportTasksReport(StaffMember $staff)
    {
        $tasks = $staff->assignedTasks()->whereNotNull('service_price')->orderBy('created_at')->get();

        $filename = 'staff-tasks-report-' . $staff->id . '-' . now()->format('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($tasks) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['المهمة', 'سعر الخدمة (شيكل)', 'الحالة', 'تاريخ التسليم', 'تاريخ الاعتماد']);

            $statusLabels = [
                'pending' => 'لم تبدأ',
                'in_progress' => 'قيد التنفيذ',
                'submitted' => 'بانتظار المراجعة',
                'approved' => 'مُعتمدة',
            ];

            $total = 0;
            foreach ($tasks as $task) {
                fputcsv($handle, [
                    $task->title,
                    number_format((float) $task->service_price, 2),
                    $statusLabels[$task->status] ?? $task->status,
                    $task->submitted_at?->format('Y-m-d H:i') ?? '—',
                    $task->approved_at?->format('Y-m-d H:i') ?? '—',
                ]);
                if ($task->status === 'approved') {
                    $total += (float) $task->service_price;
                }
            }

            fputcsv($handle, []);
            fputcsv($handle, ['إجمالي المهام المعتمدة والمدفوعة', number_format($total, 2)]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * جسر بين الحسابين: أدمن عنده حساب موظف مربوط بحسابه يقدر يوصل للوحة
     * مهامه بدون تسجيل دخول ثانٍ - الربط نفسه ما بينعمل إلا من سوبر أدمن
     * موثوق (من صفحة إدارة الموظفين)، فمافي احتمال أدمن يربط حسابه بنفسه
     * بشكل غير مصرح.
     */
    public function bridgeToTasks()
    {
        $staff = StaffMember::where('linked_admin_user_id', Auth::guard('web')->id())->first();

        if (!$staff || $staff->status !== 'active') {
            return redirect()->back()->with('error', __('حسابك غير مرتبط بحساب موظف نشط في نظام مهام الموظفين.'));
        }

        Auth::guard('staff')->login($staff, true);

        return redirect()->route('staff.tasks.index');
    }
}
