<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminStudentController extends Controller
{
    // دالة موحدة لجلب البيانات تمنع أخطاء الـ Undefined Variable
    private function getStudentsData()
    {
        return [
            'students' => User::where('role', 'student')
                ->when(request('account_state'), function ($q, $state) {
                    match ($state) {
                        'active' => $q->where('status', 'active')->whereNotNull('email_verified_at'),
                        'inactive' => $q->where('status', 'inactive'),
                        'pending' => $q->where('status', 'pending'),
                        'unverified' => $q->whereNull('email_verified_at'),
                        default => null,
                    };
                })
                ->when(request('search'), function ($q) {
                    $search = request('search');
                    // بيقبل البحث بالمعرف بأي صيغة: 233 أو ORB-233 أو #ORB-233 -
                    // نفس منطق SearchController::globalSearch بالضبط.
                    $possibleId = preg_replace('/^#?orb-?/i', '', $search);
                    $studentId = ctype_digit($possibleId) ? (int) $possibleId : null;

                    // لازم نلف شروط الـ OR بقوس واحد (closure متداخل)، وإلا
                    // orWhere('email', ...) بيتفلت من شرط where('role','student')
                    // الخارجي ويرجع نتائج لمستخدمين مش طلاب أصلاً.
                    $q->where(function ($inner) use ($search, $studentId) {
                        $inner->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');

                        if ($studentId !== null) {
                            $inner->orWhere('id', $studentId);
                        }
                    });
                })
                ->latest()
                ->paginate(12)
                ->withQueryString(),
            
            'stats' => [
                'total' => User::where('role', 'student')->count(),
                'active' => User::where('role', 'student')->where('status', 'active')->count(),
                'pending' => User::where('role', 'student')->where('status', 'pending')->count(),
                'inactive' => User::where('role', 'student')->where('status', 'inactive')->count(),
            ]
        ];
    }

    public function index()
    {
        return view('admin.students', $this->getStudentsData());
    }

    public function show($id)
    {
        $student = User::where('role', 'student')->findOrFail($id);

        // النموذج فيه عمود قديم اسمه "documents" (مصفوفة JSON) بنفس اسم علاقة
        // documents() الجديدة (StudentDocument hasMany)، فـ $student->documents
        // بيرجع قيمة العمود القديم (null) مش نتيجة العلاقة. لازم نجيبها صراحة.
        $documents = $student->documents()->get();

        return view('admin.students.show', compact('student', 'documents'));
    }

    public function updateProfileCompletion(Request $request, $studentId)
    {
        $student = User::where('role', 'student')->findOrFail($studentId);
        $validated = $request->validate([
            'profile_completion_override' => 'nullable|integer|min:0|max:100',
        ]);

        $student->profile_completion_override = $validated['profile_completion_override'] ?? null;
        $student->profile_completion = $student->calculateProfileCompletion();
        $student->save();

        return back()->with('success', $student->profile_completion_override === null
            ? 'تمت إعادة نسبة اكتمال الملف إلى الحساب التلقائي'
            : 'تم تعديل نسبة اكتمال الملف بنجاح');
    }

    public function updateDocumentStatus(Request $request, $studentId, \App\Models\StudentDocument $document)    {
        abort_unless((int) $document->user_id === (int) $studentId, 404);

        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $document->update([
            'status' => $validated['status'],
            'admin_note' => $validated['status'] === 'rejected' ? ($validated['admin_note'] ?? null) : null,
        ]);

        return redirect()->back()->with('success', __('تم تحديث حالة المستند بنجاح'));
    }

    /**
     * رفع مستند من الأدمن مباشرة على صفحة الطالب (بديل عن استخدام درايف
     * خارجي) - يُعتبر مقبولاً تلقائياً لأنه مرفوع من جهة موثوقة.
     */
    public function uploadDocument(Request $request, $studentId)
    {
        $student = User::where('role', 'student')->findOrFail($studentId);

        $validated = $request->validate([
            'label' => 'required|string|max:100',
            'category' => 'nullable|in:passport,national_id,high_school_cert,birth_cert,cv,language_cert,courses_cert,recommendation,intent_letter',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx',
        ]);

        $path = \App\Services\PrivateSupportStorage::disk()->putFile('private/student-documents', $request->file('file'));

        \App\Models\StudentDocument::create([
            'user_id' => $student->id,
            'category' => $validated['category'] ?? null,
            'label' => $validated['label'],
            'file_path' => $path,
                    'storage_disk' => 'support_private',
            'status' => 'approved',
        ]);

        $student->profile_completion = $student->calculateProfileCompletion();
        $student->save();

        return redirect()->back()->with('success', __('تم رفع المستند بنجاح'));
    }

    public function deleteDocument($studentId, \App\Models\StudentDocument $document)
    {
        abort_unless((int) $document->user_id === (int) $studentId, 404);

        // حذف الملف الفعلي من التخزين هو best-effort: فشل حذف الملف (مثلاً لو
        // كان أصلاً مفقوداً) ما لازم يمنع حذف سجل المستند من قاعدة البيانات.
        if ($document->file_path) {
            try {
                $document->disk()->delete($document->file_path);
            } catch (\Throwable $e) {
                \Log::warning('Failed to delete document file from storage: ' . $e->getMessage());
            }
        }
        $document->delete();
        $student = User::students()->findOrFail($studentId);
        $student->profile_completion = $student->calculateProfileCompletion();
        $student->save();

        return redirect()->back()->with('success', __('تم حذف المستند بنجاح'));
    }

    // ⭐ إضافة هذه الدالة لحل مشكلة الـ Error 500
    public function create()
    {
        return view('admin.students', $this->getStudentsData());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'status' => 'required|in:active,pending,inactive',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status' => $validated['status'],
            'role' => 'student',
        ]);

        // استخدم التوجيه لـ index بدلاً من back لضمان تحديث البيانات
        return redirect()->route('admin.students.index')->with('success', __('تم إضافة الطالب بنجاح'));
    }
    
    public function update(Request $request, $id)
    {
        $user = User::students()->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'status' => 'required|in:active,pending,inactive',
            'password' => 'nullable|min:8',
            'phone' => 'nullable|string|max:20',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->status = $validated['status'];
        if ($request->filled('phone')) {
            $user->phone = $validated['phone'];
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->back()->with('success', __('تم تحديث بيانات الطالب بنجاح'));
    }

    /**
     * صفحة "مساعدة الطالب على تعبئة بياناته" - تعديل شامل من الأدمن لنفس
     * الحقول اللي الطالب بيعبيها بنفسه بملفه الشخصي (فيديو مكالمة/تواصل مباشر
     * مثلاً)، بدون ما يحتاج الأدمن يسجّل دخول كالطالب.
     */
    public function editData($id)
    {
        $student = User::where('role', 'student')->findOrFail($id);
        return view('admin.students.edit', compact('student'));
    }

    public function updateData(Request $request, $id)
    {
        $student = User::where('role', 'student')->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'avatar' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
            'name_en' => 'nullable|string|max:255',
            'gender' => 'nullable|in:male,female',
            'phone' => 'nullable|string|max:20',
            'birthdate' => 'nullable|date',
            'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'national_id' => 'nullable|string|max:50',
            'passport_number' => 'nullable|string|max:50',
            'passport_expiry' => 'nullable|date',
            'passport_country' => 'nullable|string|max:100',
            'high_school_name' => 'nullable|string|max:200',
            'high_school_country' => 'nullable|string|max:100',
            'high_school_year' => 'nullable|integer|min:1950|max:2030',
            'high_school_gpa' => 'nullable|numeric|min:0|max:100',
            'high_school_branch' => 'nullable|string|max:100',
            'diploma_institute' => 'nullable|string|max:200',
            'diploma_country' => 'nullable|string|max:100',
            'diploma_year' => 'nullable|integer|min:1950|max:2030',
            'diploma_degree' => 'nullable|string|max:200',
            'diploma_gpa' => 'nullable|numeric|min:0|max:100',
            'bachelor_university' => 'nullable|string|max:200',
            'bachelor_country' => 'nullable|string|max:100',
            'bachelor_year' => 'nullable|integer|min:1950|max:2030',
            'bachelor_degree' => 'nullable|string|max:200',
            'bachelor_gpa' => 'nullable|numeric|min:0|max:100',
            'master_university' => 'nullable|string|max:200',
            'master_country' => 'nullable|string|max:100',
            'master_year' => 'nullable|integer|min:1950|max:2030',
            'master_degree' => 'nullable|string|max:200',
            'master_gpa' => 'nullable|numeric|min:0|max:100',
            'bio' => 'nullable|string|max:1000',
        ], [
            'avatar.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        ]);

        // صورة رسمية للطالب - بعض الطلبات تتطلب صورة شخصية، وأحياناً الطالب
        // يرسلها للأدمن مباشرة (واتساب/إيميل) بدل رفعها بنفسه من حسابه.
        if ($request->hasFile('avatar')) {
            if ($student->getRawOriginal('avatar')) {
                \Storage::disk('public')->delete($student->getRawOriginal('avatar'));
            }
            $validated['avatar'] = \App\Services\ImageOptimizer::store($request->file('avatar'), 'avatars', 500);
        } else {
            unset($validated['avatar']);
        }

        $student->fill($validated);
        $student->profile_completion = $student->calculateProfileCompletion();
        $student->save();

        return redirect()->route('admin.students.show', $student->id)->with('success', __('تم تحديث بيانات الطالب بنجاح'));
    }

    // دالة الحذف (Destroy)
    public function destroy($id)
    {
        $user = User::students()->findOrFail($id);
        $user->delete();

        return redirect()->back()->with('success', __('تم حذف الطالب بنجاح'));
    }

    public function toggleStatus(Request $request, User $user)
    {
        abort_unless($user->role === 'student', 404);
        $user->update(['status' => $user->status === 'active' ? 'inactive' : 'active']);
        return back()->with('success', __('تم تحديث حالة الحساب'));
    }

    // تفعيل يدوي للبريد الإلكتروني (لحالات وصول الإيميل متعثراً أو غير مضمون)
    public function verifyEmail($id)
    {
        $user = User::students()->findOrFail($id);
        $user->email_verified_at = now();
        $user->save();

        return redirect()->back()->with('success', __('تم تفعيل حساب الطالب يدوياً بنجاح'));
    }
    }
