<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminStaffController extends Controller
{
    public function index()
    {
        $staffMembers = StaffMember::latest()->get();

        return view('admin.staff', compact('staffMembers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:staff_members,email',
            'password' => 'required|string|min:6',
            'job_title' => 'nullable|string|max:255',
            'staff_role' => 'required|in:employee,manager,monitor',
        ]);

        StaffMember::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'job_title' => $validated['job_title'] ?? null,
            'staff_role' => $validated['staff_role'],
            'status' => 'active',
        ]);

        return redirect()->route('admin.staff.index')->with('success', 'تم إضافة الموظف بنجاح');
    }

    public function update(Request $request, StaffMember $staff)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:staff_members,email,' . $staff->id,
            'password' => 'nullable|string|min:6',
            'job_title' => 'nullable|string|max:255',
            'staff_role' => 'required|in:employee,manager,monitor',
            'status' => 'required|in:active,inactive',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'job_title' => $validated['job_title'] ?? null,
            'staff_role' => $validated['staff_role'],
            'status' => $validated['status'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $staff->update($data);

        return redirect()->route('admin.staff.index')->with('success', 'تم تحديث بيانات الموظف بنجاح');
    }

    public function destroy(StaffMember $staff)
    {
        $staff->delete();

        return redirect()->route('admin.staff.index')->with('success', 'تم حذف الموظف بنجاح');
    }
}
