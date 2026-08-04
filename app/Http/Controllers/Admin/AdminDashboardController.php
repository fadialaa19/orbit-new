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
    public function exportStudentsReport()
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);

        $filename = 'students-full-report-' . now()->format('Y-m-d') . '.csv';

        $headers = [
            'الاسم', 'الاسم بالإنجليزي', 'البريد الإلكتروني', 'الهاتف', 'الجنس', 'تاريخ الميلاد',
            'الدولة', 'المدينة', 'رقم الهوية', 'رقم جواز السفر', 'دولة جواز السفر', 'تاريخ انتهاء الجواز',
            'الدرجة العلمية الحالية', 'مجال الدراسة', 'الجامعة الحالية', 'سنة التخرج',
            'مدرسة الثانوية', 'دولة الثانوية', 'فرع الثانوية', 'سنة الثانوية', 'معدل الثانوية',
            'معهد الدبلوم', 'دولة الدبلوم', 'درجة الدبلوم', 'سنة الدبلوم', 'معدل الدبلوم',
            'جامعة البكالوريوس', 'دولة البكالوريوس', 'درجة البكالوريوس', 'سنة البكالوريوس', 'معدل البكالوريوس',
            'جامعة الماجستير', 'دولة الماجستير', 'درجة الماجستير', 'سنة الماجستير', 'معدل الماجستير',
            'نسبة اكتمال الملف', 'نقاط الخبرة XP', 'المستوى', 'حالة الحساب', 'تاريخ التسجيل',
        ];

        $callback = function () use ($headers) {
            $handle = fopen('php://output', 'w');
            // BOM حتى تنفتح الأحرف العربية صح داخل Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            $na = 'غير متوفر';

            User::where('role', 'student')
                ->orderBy('name')
                ->chunk(200, function ($students) use ($handle, $na) {
                    foreach ($students as $student) {
                        fputcsv($handle, [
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
                            ($student->profile_completion ?? 0) . '%',
                            $student->xp ?? 0,
                            $student->level ?? 1,
                            $student->status ?: $na,
                            $student->created_at?->format('Y-m-d') ?: $na,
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

    public function getLatestNotifications()
{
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

