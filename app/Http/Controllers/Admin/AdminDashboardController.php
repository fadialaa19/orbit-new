<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
{
    // 1. الإحصائيات السريعة
    $stats = [
        'total_students'      => \App\Models\User::where('role', 'student')->count(),
        
        // التحقق من وجود الموديلات قبل الطلب لتجنب الـ Error
        'active_scholarships' => class_exists('\App\Models\Scholarship') 
                                 ? \App\Models\Scholarship::where('status', 'active')->count() 
                                 : 0,
                                 
        'total_revenue'       => class_exists('\App\Models\Order') 
                                 ? \App\Models\Order::where('status', 'paid')->sum('amount') / 1000 
                                 : 0, // إذا لم يوجد جدول طلبات سيظهر 0K
                                 
        'pending_tickets'     => class_exists('\App\Models\SupportTicket') 
                                 ? \App\Models\SupportTicket::where('status', 'pending')->count() 
                                 : 0,
    ];

    // 2. أحدث طلبات الالتحاق
    $recent_applications = ScholarshipApplication::with(['user', 'scholarship'])
        ->latest()
        ->take(6)
        ->get();

    return view('admin.index', compact('stats', 'recent_applications'));
}

    /**
     * تصدير تقرير CSV بكامل بيانات الطلاب - للمدير العام فقط.
     */
    public function exportStudentsReport(Request $request)
    {
        if ($request->filled('fields')) {
            return $this->exportSelectedStudentFields($request);
        }

        $filename = 'students-full-report-' . now()->format('Y-m-d') . '.csv';

        // تصنيفات المستندات الثابتة (نفس المفاتيح المستخدمة بلوحة الطالب
        // ومايگريشن student_documents) - كل وحدة بتاخد عمود رابط مستقل
        // بالتصدير، وأي مستند إضافي مخصص (category فاضي) بينضاف بعمود
        // واحد أخير مجمّع حتى ما تصير أعمدة لا نهائية.
        $documentLabels = [
            'passport' => 'جواز السفر',
            'national_id' => 'الهوية الشخصية',
            'high_school_cert' => 'شهادة الثانوية',
            'birth_cert' => 'شهادة الميلاد',
            'cv' => 'السيرة الذاتية (CV)',
            'language_cert' => 'شهادة لغة',
            'courses_cert' => 'شهادة دورات',
            'recommendation' => 'خطاب توصية',
            'intent_letter' => 'خطاب نية',
        ];

        $headers = [
            'المعرف', 'الاسم', 'الاسم بالإنجليزي', 'البريد الإلكتروني', 'الهاتف', 'الجنس', 'تاريخ الميلاد',
            'الدولة', 'المدينة', 'رقم الهوية', 'رقم جواز السفر', 'دولة جواز السفر', 'تاريخ انتهاء الجواز',
            'الدرجة العلمية الحالية', 'مجال الدراسة', 'الجامعة الحالية', 'سنة التخرج',
            'مدرسة الثانوية', 'دولة الثانوية', 'فرع الثانوية', 'سنة الثانوية', 'معدل الثانوية',
            'معهد الدبلوم', 'دولة الدبلوم', 'درجة الدبلوم', 'سنة الدبلوم', 'معدل الدبلوم',
            'جامعة البكالوريوس', 'دولة البكالوريوس', 'درجة البكالوريوس', 'سنة البكالوريوس', 'معدل البكالوريوس',
            'جامعة الماجستير', 'دولة الماجستير', 'درجة الماجستير', 'سنة الماجستير', 'معدل الماجستير',
            'نسبة اكتمال الملف', 'نقاط الخبرة XP', 'المستوى', 'حالة الحساب', 'تاريخ التسجيل',
            ...array_values($documentLabels),
            'مستندات إضافية',
        ];

        $callback = function () use ($headers, $documentLabels) {
            $handle = fopen('php://output', 'w');
            // BOM حتى تنفتح الأحرف العربية صح داخل Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            $na = 'غير متوفر';

            User::where('role', 'student')
                ->with('documents')
                ->orderBy('name')
                ->chunk(200, function ($students) use ($handle, $na, $documentLabels) {
                    foreach ($students as $student) {
                        // مستند لكل تصنيف ثابت - رابطه من السيرفر مباشرة لو مرفوع،
                        // وأي مستند مخصص (category فاضي أو مش من القائمة الثابتة)
                        // بينجمع بعمود "مستندات إضافية" لحاله.
                        //
                        // مهم: لازم getRelation('documents') مش $student->documents -
                        // عمود users.documents (JSON قديم) بنفس الاسم بيغطي على علاقة
                        // User::documents() لما توصله عبر الخاصية السحرية، فبيرجع القيمة
                        // الخام (غالباً null) بدل الـ Collection المحمّلة فعلياً.
                        $studentDocuments = $student->getRelation('documents');
                        $docsByCategory = $studentDocuments->keyBy('category');
                        $documentLinks = [];
                        foreach ($documentLabels as $key => $label) {
                            $doc = $docsByCategory->get($key);
                            $documentLinks[] = $doc ? $doc->url : $na;
                        }

                        $extraDocs = $studentDocuments->reject(fn ($doc) => $doc->category && isset($documentLabels[$doc->category]));
                        $extraDocsText = $extraDocs->isEmpty()
                            ? $na
                            : $extraDocs->map(fn ($doc) => $doc->label . ': ' . $doc->url)->implode(' | ');

                        fputcsv($handle, [
                            '#ORB-' . $student->id,
                            $student->name,
                            $student->name_en ?: $na,
                            $student->email,
                            $student->phone ?: $na,
                            $student->gender ?: $na,
                            $student->birthdate ?: $na,
                            $student->country ?: $na,
                            $student->city ?: $na,
                            $student->national_id ?: $na,
                            $student->passport_number ?: $na,
                            $student->passport_country ?: $na,
                            $student->passport_expiry ?: $na,
                            $student->degree ?: $na,
                            $student->field_of_study ?: $na,
                            $student->university ?: $na,
                            $student->graduation_year ?: $na,
                            $student->high_school_name ?: $na,
                            $student->high_school_country ?: $na,
                            $student->high_school_branch ?: $na,
                            $student->high_school_year ?: $na,
                            $student->high_school_gpa ?: $na,
                            $student->diploma_institute ?: $na,
                            $student->diploma_country ?: $na,
                            $student->diploma_degree ?: $na,
                            $student->diploma_year ?: $na,
                            $student->diploma_gpa ?: $na,
                            $student->bachelor_university ?: $na,
                            $student->bachelor_country ?: $na,
                            $student->bachelor_degree ?: $na,
                            $student->bachelor_year ?: $na,
                            $student->bachelor_gpa ?: $na,
                            $student->master_university ?: $na,
                            $student->master_country ?: $na,
                            $student->master_degree ?: $na,
                            $student->master_year ?: $na,
                            $student->master_gpa ?: $na,
                            $student->calculateProfileCompletion() . '%',
                            $student->xp ?? 0,
                            $student->level ?? 1,
                            $student->status ?: $na,
                            $student->created_at?->format('Y-m-d') ?: $na,
                            ...$documentLinks,
                            $extraDocsText,
                        ]);
                    }
                });

            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    }

    private function exportSelectedStudentFields(Request $request)
    {
        $definitions = [
            'id' => ['المعرف', fn ($s) => '#ORB-' . $s->id], 'name' => ['الاسم', fn ($s) => $s->name],
            'name_en' => ['الاسم بالإنجليزية', fn ($s) => $s->name_en], 'email' => ['البريد الإلكتروني', fn ($s) => $s->email],
            'phone' => ['الهاتف', fn ($s) => $s->phone], 'status' => ['حالة الحساب', fn ($s) => $s->status],
            'profile_completion' => ['نسبة اكتمال الملف', fn ($s) => $s->calculateProfileCompletion() . '%'],
            'country' => ['الدولة', fn ($s) => $s->country], 'city' => ['المدينة', fn ($s) => $s->city],
            'national_id' => ['رقم الهوية', fn ($s) => $s->national_id], 'passport_number' => ['رقم جواز السفر', fn ($s) => $s->passport_number],
            'degree' => ['الدرجة العلمية', fn ($s) => $s->degree], 'field_of_study' => ['مجال الدراسة', fn ($s) => $s->field_of_study],
            'university' => ['الجامعة', fn ($s) => $s->university], 'graduation_year' => ['سنة التخرج', fn ($s) => $s->graduation_year],
            'xp' => ['نقاط XP', fn ($s) => $s->xp], 'created_at' => ['تاريخ التسجيل', fn ($s) => $s->created_at?->format('Y-m-d')],
        ];
        $fields = collect($request->input('fields', []))->filter(fn ($field) => isset($definitions[$field]))->unique()->values()->all();
        abort_if(empty($fields), 422, 'يجب اختيار حقل واحد على الأقل للتصدير.');
        $filename = 'students-selected-report-' . now()->format('Y-m-d') . '.csv';
        return response()->stream(function () use ($definitions, $fields) {
            $handle = fopen('php://output', 'w'); fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map(fn ($field) => $definitions[$field][0], $fields));
            User::where('role', 'student')->orderBy('name')->chunk(200, function ($students) use ($handle, $definitions, $fields) {
                foreach ($students as $student) fputcsv($handle, array_map(fn ($field) => $definitions[$field][1]($student) ?? '', $fields));
            });
            fclose($handle);
        }, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"{$filename}\""]);
    }

    public function getLatestNotifications(){
    // نجلب آخر 5 إشعارات للمدير المسجل دخوله
    $notifications = auth()->user()->notifications()->take(5)->get()->map(function($n) {
        return [
            'id' => $n->id,
            'data' => $n->data, // تحتوي على title, message, link
            'read_at' => $n->read_at,
            'created_at_human' => $n->created_at->diffForHumans(),
        ];
    });

    return response()->json($notifications);
}

    public function notifications()
    {
        $notifications = auth()->user()->notifications()->latest()->paginate(20);

        return view('admin.notifications', compact('notifications'));
    }
}

