<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\GroqChatController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminScholarshipController;
use App\Http\Controllers\Admin\AdminStudentController;
use App\Http\Controllers\Admin\AdminTicketController;
use App\Http\Controllers\Admin\AdminAdminController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminTestimonialController;
use App\Http\Controllers\Admin\ScholarshipRichTextUploadController;

Route::get('/sitemap.xml', function () {
    $urls = [
        ['loc' => url('/'), 'priority' => '1.0'],
        ['loc' => route('guest.scholarships'), 'priority' => '0.9'],
        ['loc' => route('guest.about'), 'priority' => '0.7'],
        ['loc' => route('guest.services'), 'priority' => '0.7'],
        ['loc' => route('guest.services.documents'), 'priority' => '0.6'],
        ['loc' => route('guest.contact'), 'priority' => '0.6'],
        ['loc' => route('guest.announcements.index'), 'priority' => '0.6'],
        ['loc' => route('guest.meets.index'), 'priority' => '0.6'],
    ];

    return response()->view('sitemap', ['urls' => $urls])
        ->header('Content-Type', 'text/xml');
})->name('sitemap');

Route::get('/', function () {
    $testimonials = \App\Models\Testimonial::active()->latest()->get();
    $teamMembers = \App\Models\User::admins()->where('status', 'active')->where('show_on_team', true)->get()
        ->concat(\App\Models\StaffMember::where('status', 'active')->where('show_on_site', true)->get());

    $stats = [
        'students' => \App\Models\User::where('role', 'student')->count(),
        'scholarships' => \App\Models\Scholarship::where('status', 'active')->count(),
        'successStories' => \App\Models\Testimonial::where('status', 'approved')->count(),
        'countries' => \App\Models\Scholarship::whereNotNull('country')->distinct('country')->count('country'),
        'universities' => \App\Models\Scholarship::whereNotNull('university')->distinct('university')->count('university'),
        'avgRating' => \App\Models\Testimonial::where('status', 'approved')->avg('rating'),
    ];

    $setting = \App\Models\Setting::firstOrCreate(['id' => 1]);

    return view('home', compact('testimonials', 'teamMembers', 'stats', 'setting'));
})->name('home');

Route::get('/login', function () {
    return view('auth.login');
})->name('login')->middleware('guest');

Route::post('/login', [AuthController::class, 'login']);

Route::post('/qr-login/{token}/consume', [\App\Http\Controllers\Api\Mobile\QrLoginController::class, 'consumeWeb'])
    ->middleware(['guest', 'throttle:30,1'])
    ->name('qr-login.consume');

Route::post('/locale/{locale}', function (Request $request, string $locale) {
    if (in_array($locale, ['ar', 'en'], true) && \App\Models\Setting::get('language_switch_enabled', true)) {
        $request->session()->put('locale', $locale);
    }

    return back();
})->name('locale.switch');

Route::post('/locale-content', \App\Http\Controllers\UiTranslationController::class)
    ->middleware('throttle:30,1')->name('locale.content');

Route::get('/register', function (Request $request) {
    if ($request->has('ref')) {
        // تخزين ID الشخص الداعي في السيشين لمدة نصف ساعة مثلاً
        session(['referrer_id' => $request->query('ref')]);
    }
    if ($request->has('campaign_gift')) {
        // علم هدية بانر الحملة (XP يُحدَّد من لوحة الأدمن) - يُستهلك ويُحذف من الجلسة داخل AuthController::register()
        session(['campaign_gift' => true]);
    }
    $campaignXpGift = \App\Models\Setting::get('campaign_banner_xp_gift');
    return view('auth.register', compact('campaignXpGift'));
})->name('register')->middleware('guest');

Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Forgot / reset password
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [\App\Http\Controllers\Auth\PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Auth\PasswordResetController::class, 'reset'])->name('password.update');
});

// Email verification (6-digit code)
Route::get('/email/verify-code', [\App\Http\Controllers\VerifyEmailController::class, 'showCodeForm'])
    ->name('verification.code.form');
Route::post('/email/verify-code', [\App\Http\Controllers\VerifyEmailController::class, 'verifyCode'])
    ->name('verification.code.verify')
    ->middleware('throttle:10,1');
Route::post('/email/resend-code', [\App\Http\Controllers\VerifyEmailController::class, 'resendCode'])
    ->name('verification.code.resend')
    ->middleware('throttle:3,5');


// Google OAuth
require __DIR__ . '/google.php';

// Guest pages (Pre-login)
Route::get('/scholarships', [App\Http\Controllers\GuestController::class, 'scholarships'])->name('guest.scholarships');
Route::get('/scholarships/{scholarship}', [App\Http\Controllers\GuestController::class, 'scholarshipShow'])->name('guest.scholarships.show');
Route::get('/about', [App\Http\Controllers\GuestController::class, 'about'])->name('guest.about');
Route::get('/services', [App\Http\Controllers\GuestController::class, 'services'])->name('guest.services');
Route::get('/services/official-documents', [App\Http\Controllers\GuestController::class, 'documentServices'])->name('guest.services.documents');
Route::get('/contact', [App\Http\Controllers\GuestController::class, 'contact'])->name('guest.contact');
Route::post('/contact', [App\Http\Controllers\GuestController::class, 'submitContact'])->middleware('throttle:contact-form')->name('guest.contact.submit');
Route::view('/privacy-policy', 'guest.privacy-policy')->name('guest.privacy-policy');

// صفحة إعلان عامة قابلة للمشاركة مع أي زائر - نفس الرابط لكل الطلاب والزوار
Route::get('/announcements', [App\Http\Controllers\GuestAnnouncementController::class, 'index'])->name('guest.announcements.index');
Route::get('/announcements/{announcement}', [App\Http\Controllers\GuestAnnouncementController::class, 'show'])->name('guest.announcements.show');

// اللقاءات الإرشادية - قابلة للمشاركة والتصفح للجميع، رابط الانضمام الفعلي
// بيضل مخفي لحد ما الطالب يسجّل دخول ويحجز مقعد (حجز/إلغاء تحت مسار dashboard)
Route::get('/meets', [App\Http\Controllers\MeetController::class, 'index'])->name('guest.meets.index');
Route::get('/meets/{meet}', [App\Http\Controllers\MeetController::class, 'show'])->name('guest.meets.show');


/*
|--------------------------------------------------------------------------
| Admin Routes (لوحة تحكم المدراء والصلاحيات المخصصة)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth'])->name('admin.')->group(function () {

    // 1️⃣ لوحة التحكم الرئيسية (متاحة لكل من يملك صلاحية dashboard)
    Route::middleware(['check.permission:dashboard'])->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    });

    // تصدير تقرير بيانات الطلاب - صلاحية مستقلة تُمنح لمن نحدده، بغض النظر
    // عن صلاحية dashboard
    Route::middleware(['check.permission:export-reports'])->group(function () {
        Route::get('/dashboard/export-students', [AdminDashboardController::class, 'exportStudentsReport'])->name('dashboard.export-students');
    });

    // إشعارات الأدمن والبحث الشامل (متاحة لأي أدمن مسجّل دخول)
    Route::get('/notifications/latest', [AdminDashboardController::class, 'getLatestNotifications'])->name('notifications.latest');
    Route::get('/notifications', [AdminDashboardController::class, 'notifications'])->name('notifications.index');
    Route::get('/search', [\App\Http\Controllers\Admin\SearchController::class, 'globalSearch'])->name('search');

    // ملفي الشخصي (بيانات + كلمة مرور) - متاح لأي أدمن مسجّل دخول لحسابه هو
    // فقط، بغض النظر عن صلاحياته؛ لا علاقة له بصفحة "المدراء والصلاحيات"
    // اللي محصورة بصلاحية admins لإدارة حسابات الآخرين.
    Route::get('/profile', [\App\Http\Controllers\Admin\AdminProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [\App\Http\Controllers\Admin\AdminProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [\App\Http\Controllers\Admin\AdminProfileController::class, 'updatePassword'])->name('profile.password');

    // 2️⃣ إدارة المنح الدراسية - العرض (index/show) متاح لصلاحية scholarships
    // الكاملة أو scholarships-view للقراءة فقط، أما الإضافة/التعديل/الحذف
    // فتبقى محصورة بصلاحية scholarships الكاملة.
    // ملاحظة مهمة: مجموعة except (فيها create بمسار ثابت admin/scholarships/create)
    // يجب أن تُسجَّل قبل مجموعة only(['index','show']) (فيها show بمسار متغيّر
    // admin/scholarships/{scholarship})، وإلا Laravel رح يفسّر "create" كقيمة
    // {scholarship} لأن الراوت الديناميكي سُجّل أولاً، فتطلع 404.
    Route::middleware(['check.permission:scholarships'])->group(function () {
        Route::get('scholarships-trash', [AdminScholarshipController::class, 'trash'])->name('scholarships.trash');
        Route::post('scholarships-trash/expired', [AdminScholarshipController::class, 'deleteExpired'])->name('scholarships.trash.expired');
        Route::delete('scholarships-trash/empty', [AdminScholarshipController::class, 'emptyTrash'])->name('scholarships.trash.empty');
        Route::patch('scholarships-trash/{id}/restore', [AdminScholarshipController::class, 'restore'])->name('scholarships.trash.restore');
        Route::delete('scholarships-trash/{id}', [AdminScholarshipController::class, 'forceDelete'])->name('scholarships.trash.force-delete');
        Route::resource('scholarships', AdminScholarshipController::class)->except(['index', 'show']);
        Route::post('/scholarships/generate-sections', [AdminScholarshipController::class, 'generateAllSections'])->name('scholarships.generate-sections');
        Route::post('/scholarships/ai-autofill-text', [AdminScholarshipController::class, 'aiAutofillFromText'])->name('scholarships.ai-autofill-text');
        Route::patch('/scholarships/{scholarship}/priority', [AdminScholarshipController::class, 'updatePriority'])->name('scholarships.priority');
        Route::post('/scholarships/rich-text/upload-image', [ScholarshipRichTextUploadController::class, 'uploadImage'])->name('scholarships.rich-text.upload-image');
    });
    Route::middleware(['check.permission:scholarships,scholarships-view'])->group(function () {
        Route::resource('scholarships', AdminScholarshipController::class)->only(['index', 'show']);
    });

    // 3️⃣ إدارة الطلاب
    Route::middleware(['check.permission:students'])->group(function () {
        Route::resource('students', AdminStudentController::class);
        Route::patch('students/{user}/toggle', [AdminStudentController::class, 'toggleStatus'])->name('students.toggle');
        Route::post('students/{id}/verify-email', [AdminStudentController::class, 'verifyEmail'])->name('students.verify-email');
        Route::patch('students/{student}/profile-completion', [AdminStudentController::class, 'updateProfileCompletion'])->name('students.profile-completion');

        // رفع وإدارة مستندات الطلاب - صلاحية إضافية منفصلة فوق صلاحية "students"
        // الأساسية، حتى ما يقدر أي أدمن عنده وصول عام للطلاب يرفع/يحذف مستندات
        // إلا لو منحته هاي الصلاحية تحديداً.
        Route::middleware(['check.permission:students-documents'])->group(function () {
            Route::post('students/{student}/documents', [AdminStudentController::class, 'uploadDocument'])->name('students.documents.upload');
            Route::patch('students/{student}/documents/{document}', [AdminStudentController::class, 'updateDocumentStatus'])->name('students.documents.status');
            Route::delete('students/{student}/documents/{document}', [AdminStudentController::class, 'deleteDocument'])->name('students.documents.delete');
        });

        // تعديل شامل لبيانات الطالب (زر "تعديل بيانات الطالب") - صلاحية إضافية
        // منفصلة فوق صلاحية "students" الأساسية، حتى ما يقدر أي أدمن عنده وصول
        // عام للطلاب يعدّل كل بياناتهم الشخصية والتعليمية إلا لو منحته هاي
        // الصلاحية تحديداً.
        Route::middleware(['check.permission:students-edit-data'])->group(function () {
            Route::get('students/{id}/edit-data', [AdminStudentController::class, 'editData'])->name('students.edit-data');
            Route::put('students/{id}/edit-data', [AdminStudentController::class, 'updateData'])->name('students.update-data');
        });
    });

    // 4️⃣ طلبات التقديم (Orders)
    Route::middleware(['check.permission:applications'])->group(function () {
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::patch('orders/{order}/update-status', [AdminOrderController::class, 'updateStatus'])->name('orders.update-status');
    });

    // 5️⃣ الدعم الفني وتذاكر المساعدة (صفحة مستقلة كاملة، لا علاقة لها بطلبات
    // الأوراق الرسمية أدناه - كل صفحة براوت وصلاحية منفصلة، والفحص الدقيق
    // لكل تذكرة يصير كمان داخل الكونترولر كطبقة حماية إضافية)
    Route::middleware(['check.permission:support,official-documents'])->group(function () {
        Route::resource('tickets', AdminTicketController::class);
        Route::get('document-requests', [AdminTicketController::class, 'documentRequestsIndex'])->name('document-requests.index');
        Route::post('tickets/{ticket}/reply', [AdminTicketController::class, 'reply'])->name('tickets.reply');
        Route::patch('tickets/{ticket}/rename', [AdminTicketController::class, 'rename'])->name('tickets.rename');
        Route::patch('tickets/{ticket}/priority', [AdminTicketController::class, 'updatePriority'])->name('tickets.priority');
        Route::delete('tickets/{ticket}/messages/{messageId}', [AdminTicketController::class, 'deleteMessage'])->name('tickets.messages.delete');
    });

    // 6️⃣ رسائل اتصل بنا وآراء العملاء (Contacts & Testimonials)
    Route::middleware(['check.permission:contacts'])->group(function () {
        Route::resource('testimonials', AdminTestimonialController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('testimonials/{testimonial}/toggle', [AdminTestimonialController::class, 'toggleStatus'])->name('testimonials.toggle');
        Route::patch('testimonials/{testimonial}/approve', [AdminTestimonialController::class, 'approve'])->name('testimonials.approve');
        Route::patch('testimonials/{testimonial}/reject', [AdminTestimonialController::class, 'reject'])->name('testimonials.reject');

        Route::get('contact-messages', [\App\Http\Controllers\Admin\AdminContactMessageController::class, 'index'])->name('contact-messages.index');
        Route::patch('contact-messages/{contactMessage}/status', [\App\Http\Controllers\Admin\AdminContactMessageController::class, 'updateStatus'])->name('contact-messages.status');
        Route::delete('contact-messages', [\App\Http\Controllers\Admin\AdminContactMessageController::class, 'destroyAll'])->name('contact-messages.destroy-all');
        Route::delete('contact-messages/{contactMessage}', [\App\Http\Controllers\Admin\AdminContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
    });

    // 6️⃣.5 المجتمعات (Communities)
    Route::middleware(['check.permission:communities,support'])->group(function () {
        Route::resource('communities', \App\Http\Controllers\Admin\AdminCommunityController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('communities/{community}/toggle', [\App\Http\Controllers\Admin\AdminCommunityController::class, 'toggleStatus'])->name('communities.toggle');
    });

    // 6️⃣.55 استخراج الأوراق الرسمية (المستندات المتاحة للطلب)
    Route::middleware(['check.permission:official-documents,support'])->group(function () {
        Route::resource('official-documents', \App\Http\Controllers\Admin\AdminOfficialDocumentController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('official-documents/{official_document}/toggle', [\App\Http\Controllers\Admin\AdminOfficialDocumentController::class, 'toggleStatus'])->name('official-documents.toggle');
    });

    // 6️⃣.56 لوحة الإعلانات (تظهر بأعلى لوحة تحكم الطالب)
    Route::middleware(['check.permission:announcements,support'])->group(function () {
        Route::resource('announcements', \App\Http\Controllers\Admin\AdminAnnouncementController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('announcements/{announcement}/toggle', [\App\Http\Controllers\Admin\AdminAnnouncementController::class, 'toggleStatus'])->name('announcements.toggle');
        Route::post('announcements/rich-text/upload-image', [\App\Http\Controllers\Admin\AnnouncementRichTextUploadController::class, 'uploadImage'])->name('announcements.rich-text.upload-image');
    });

    // 6️⃣.57 اللقاءات الإرشادية (طلاب سافروا يشاركوا تجربتهم) - حجز مقاعد وتتبع حضور
    Route::middleware(['check.permission:meets'])->group(function () {
        Route::resource('meets', \App\Http\Controllers\Admin\AdminMeetController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('meets/{meet}/reservations', [\App\Http\Controllers\Admin\AdminMeetController::class, 'reservations'])->name('meets.reservations');
        Route::post('meets/{meet}/send-reminder', [\App\Http\Controllers\Admin\AdminMeetController::class, 'sendReminder'])->name('meets.send-reminder');
        Route::patch('meets/reservations/{reservation}/attendance', [\App\Http\Controllers\Admin\AdminMeetController::class, 'updateAttendance'])->name('meets.reservations.attendance');
    });

    // 6️⃣.6 التحكم بنقاط XP للطلاب
    Route::middleware(['check.permission:xp'])->group(function () {
        Route::get('xp', [\App\Http\Controllers\Admin\AdminXpController::class, 'index'])->name('xp.index');
        Route::post('xp/{student}/adjust', [\App\Http\Controllers\Admin\AdminXpController::class, 'adjust'])->name('xp.adjust');
    });

    // 6️⃣.7 إدارة طلبات استبدال نقاط XP (متجر الخدمات)
    Route::middleware(['check.permission:xp-requests'])->group(function () {
        Route::get('xp-redemptions', [\App\Http\Controllers\Admin\AdminXpRedemptionController::class, 'index'])->name('xp-redemptions.index');
        Route::get('xp-redemptions/{redemptionRequest}', [\App\Http\Controllers\Admin\AdminXpRedemptionController::class, 'show'])->name('xp-redemptions.show');
        Route::patch('xp-redemptions/{redemptionRequest}', [\App\Http\Controllers\Admin\AdminXpRedemptionController::class, 'updateStatus'])->name('xp-redemptions.update-status');
        Route::post('xp-redemptions/services', [\App\Http\Controllers\Admin\AdminXpRedemptionController::class, 'storeService'])->name('xp-redemptions.services.store');
        Route::patch('xp-redemptions/services/{service}', [\App\Http\Controllers\Admin\AdminXpRedemptionController::class, 'updateService'])->name('xp-redemptions.services.update');
        Route::patch('xp-redemptions/{redemptionRequest}/title', [\App\Http\Controllers\Admin\AdminXpRedemptionController::class, 'updateTitle'])->name('xp-redemptions.title');
        Route::post('xp-redemptions/{redemptionRequest}/messages', [\App\Http\Controllers\Admin\AdminXpRedemptionController::class, 'storeMessage'])->name('xp-redemptions.messages.store');
        Route::delete('xp-redemptions/messages/{message}', [\App\Http\Controllers\Admin\AdminXpRedemptionController::class, 'destroyMessage'])->name('xp-redemptions.messages.destroy');
    });

    // 6️⃣.8 تذاكر خدمات الطلاب (تقديمات/سيرة ذاتية/خطابات تُنجَز يدوياً من الفريق)
    Route::middleware(['check.permission:service-tickets'])->group(function () {
        Route::get('service-tickets', [\App\Http\Controllers\Admin\AdminServiceTicketController::class, 'index'])->name('service-tickets.index');
        Route::get('service-tickets/{ticket}', [\App\Http\Controllers\Admin\AdminServiceTicketController::class, 'show'])->name('service-tickets.show');
        Route::post('service-tickets', [\App\Http\Controllers\Admin\AdminServiceTicketController::class, 'store'])->name('service-tickets.store');
        Route::patch('service-tickets/{ticket}/assign', [\App\Http\Controllers\Admin\AdminServiceTicketController::class, 'assign'])->name('service-tickets.assign');
        Route::post('service-tickets/{ticket}/approve', [\App\Http\Controllers\Admin\AdminServiceTicketController::class, 'approve'])->name('service-tickets.approve');
        Route::post('service-tickets/{ticket}/reject', [\App\Http\Controllers\Admin\AdminServiceTicketController::class, 'reject'])->name('service-tickets.reject');
        Route::patch('service-tickets/{ticket}', [\App\Http\Controllers\Admin\AdminServiceTicketController::class, 'update'])->name('service-tickets.update');
        Route::delete('service-tickets/{ticket}', [\App\Http\Controllers\Admin\AdminServiceTicketController::class, 'destroy'])->name('service-tickets.destroy');
        Route::post('service-tickets/purge-files', [\App\Http\Controllers\Admin\AdminServiceTicketController::class, 'purgeAllFiles'])->name('service-tickets.purge-files');
    });

    // 7️⃣ إدارة المدراء والصلاحيات + الإعدادات العامة
    Route::middleware(['check.permission:admins'])->group(function () {
        Route::resource('admins', AdminAdminController::class);
        Route::resource('settings', AdminSettingsController::class)->only(['index', 'update']);
        Route::get('/privacy-policy', [\App\Http\Controllers\Admin\AdminPrivacyPolicyController::class, 'edit'])->name('privacy-policy.edit');
        Route::put('/privacy-policy', [\App\Http\Controllers\Admin\AdminPrivacyPolicyController::class, 'update'])->name('privacy-policy.update');
    });

    // 8️⃣ إدارة حسابات نظام مهام الموظفين الداخلي (منفصل تماماً عن حسابات
    // الأدمن/الطلاب - هاي بس صفحة إنشاء/تعديل الحسابات، تسجيل الدخول
    // والاستخدام الفعلي يصير من /staff بحارس مختلف بالكامل)
    Route::middleware(['check.permission:staff-accounts'])->group(function () {
        Route::resource('staff', \App\Http\Controllers\Admin\AdminStaffController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('staff/{staff}/tasks-report', [\App\Http\Controllers\Admin\AdminStaffController::class, 'exportTasksReport'])->name('staff.tasks-report');
    });

    // 8️⃣.5 إدارة الشؤون المالية والميزانية - محصورة بمن يمنحه المدير العام
    // صلاحية "financial-reports" صراحة، تماماً متل بقية الصلاحيات المخصصة
    Route::middleware(['check.permission:financial-reports'])->prefix('finance')->name('finance.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminFinanceController::class, 'index'])->name('index');
        Route::get('transactions', [\App\Http\Controllers\Admin\AdminFinanceController::class, 'transactions'])->name('transactions');
        Route::post('transactions', [\App\Http\Controllers\Admin\AdminFinanceController::class, 'store'])->name('store');
        Route::put('transactions/{transaction}', [\App\Http\Controllers\Admin\AdminFinanceController::class, 'update'])->name('update');
        Route::delete('transactions/{transaction}', [\App\Http\Controllers\Admin\AdminFinanceController::class, 'destroy'])->name('destroy');
        Route::get('reports', [\App\Http\Controllers\Admin\AdminFinanceController::class, 'reports'])->name('reports');
        Route::get('reports/export', [\App\Http\Controllers\Admin\AdminFinanceController::class, 'exportReport'])->name('reports.export');
    });

    // متاح لأي أدمن مسجّل دخول (بدون شرط صلاحية staff-accounts) لأنه خاص
    // بحسابه الشخصي المرتبط هو، مش بإدارة حسابات الموظفين الآخرين
    Route::post('staff-bridge', [\App\Http\Controllers\Admin\AdminStaffController::class, 'bridgeToTasks'])->name('staff.bridge');

    // شات المدراء الداخلي - متاح لأي حساب أدمن (التفعيل/الإيقاف نفسه محصور
    // بالمدير العام من صفحة الإعدادات، مش من هون)
    Route::get('team-chat', [\App\Http\Controllers\Admin\AdminTeamChatController::class, 'index'])->name('team-chat.index');
    Route::get('team-chat/messages', [\App\Http\Controllers\Admin\AdminTeamChatController::class, 'messages'])->name('team-chat.messages');
    Route::post('team-chat/send', [\App\Http\Controllers\Admin\AdminTeamChatController::class, 'send'])->name('team-chat.send');
});


/*
|--------------------------------------------------------------------------
| Student Dashboard Routes
|--------------------------------------------------------------------------
*/
Route::prefix('dashboard')->middleware(['auth', 'verified.ensure', 'ensure.student'])->name('dashboard.')->group(function () {

    // Student Dashboard APIs
    Route::get('/my-tickets/api', [\App\Http\Controllers\DashboardApiController::class, 'myTickets'])->name('my-tickets-api');
    Route::get('/my-favorites/api', [\App\Http\Controllers\DashboardApiController::class, 'myFavorites'])->name('my-favorites-api');
    Route::get('/my-notifications/api', [\App\Http\Controllers\DashboardApiController::class, 'myNotifications'])->name('my-notifications-api');
    Route::post('/notifications/read-all', [\App\Http\Controllers\DashboardApiController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

    Route::get('/student', [StudentDashboardController::class, 'student'])->name('student');
    Route::post('/qr-login/{token}/approve', [\App\Http\Controllers\Api\Mobile\QrLoginController::class, 'approve'])
        ->middleware('throttle:30,1')
        ->name('qr-login.approve');
    Route::get('/scholarships', [StudentDashboardController::class, 'scholarships'])->name('scholarships');
    Route::get('/scholarships/{scholarship}', [StudentDashboardController::class, 'show'])->name('scholarships.show');
    Route::post('/scholarships/{scholarship}/favorite', [StudentDashboardController::class, 'toggleFavorite'])->name('scholarships.favorite');
    Route::post('/scholarships/match-scores', [StudentDashboardController::class, 'computeMatchScores'])->middleware('throttle:match-scores')->name('scholarships.match-scores');
    Route::post('/xp-heartbeat', [StudentDashboardController::class, 'xpHeartbeat'])->middleware('throttle:xp-heartbeat')->name('xp-heartbeat');
    Route::get('/xp', [StudentDashboardController::class, 'xp'])->name('xp');
    Route::post('/xp/redeem', [StudentDashboardController::class, 'redeemXp'])->name('xp.redeem');
    Route::get('/xp/redemptions/{redemptionRequest}', [StudentDashboardController::class, 'xpRedemptionShow'])->name('xp-redemptions.show');
    Route::post('/xp/redemptions/{redemptionRequest}/messages', [StudentDashboardController::class, 'xpRedemptionMessage'])->name('xp-redemptions.messages.store');
    Route::post('/meets/{meet}/reserve', [\App\Http\Controllers\MeetController::class, 'reserve'])->name('meets.reserve');
    Route::delete('/meets/{meet}/reserve', [\App\Http\Controllers\MeetController::class, 'cancelReservation'])->name('meets.cancel');
    Route::get('/my-applications', [\App\Http\Controllers\UserApplicationController::class, 'index'])->name('applications');

    Route::get('/services', [StudentDashboardController::class, 'services'])->name('services');
    Route::get('/profile', [StudentDashboardController::class, 'profile'])->name('profile');
    Route::put('/profile', [StudentDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::post('/documents', [StudentDashboardController::class, 'storeDocument'])->name('documents.store');
    Route::patch('/documents/{document}', [StudentDashboardController::class, 'renameDocument'])->name('documents.rename');
    Route::delete('/documents/{document}', [StudentDashboardController::class, 'destroyDocument'])->name('documents.destroy');
    Route::get('/favorites', [StudentDashboardController::class, 'favorites'])->name('favorites');
    Route::get('/notifications', [StudentDashboardController::class, 'notifications'])->name('notifications');
    Route::get('/settings', [StudentDashboardController::class, 'settings'])->name('settings');
    Route::put('/settings', [StudentDashboardController::class, 'updateSettings'])->name('settings.update');
    Route::get('/my-tickets', [StudentDashboardController::class, 'myTickets'])->name('tickets');
    Route::get('/my-tickets/{ticket}', [StudentDashboardController::class, 'ticketShow'])->name('tickets.show');
    Route::get('/communications', [StudentDashboardController::class, 'communications'])->name('communications');
    Route::get('/testimonial', [StudentDashboardController::class, 'testimonial'])->name('testimonial');
    Route::post('/testimonial', [StudentDashboardController::class, 'storeTestimonial'])->name('testimonial.store');
    Route::put('/testimonial', [StudentDashboardController::class, 'updateTestimonial'])->name('testimonial.update');
    Route::get('/community', [StudentDashboardController::class, 'community'])->name('community');
    Route::get('/announcements', [\App\Http\Controllers\StudentAnnouncementController::class, 'index'])->name('announcements');
    Route::get('/document-requests', [StudentDashboardController::class, 'documentRequests'])->name('document-requests');
    Route::post('/document-requests', [StudentDashboardController::class, 'submitDocumentRequest'])->name('document-requests.submit');

    // Scholarship Premium Checkout (orders)
    Route::get('/scholarships/{scholarship}/pay', [\App\Http\Controllers\StudentScholarshipCheckoutController::class, 'show'])
        ->middleware(\App\Http\Middleware\AllowFreeModeForPayments::class)
        ->name('scholarships.pay');
    Route::post('/scholarships/{scholarship}/pay', [\App\Http\Controllers\StudentScholarshipCheckoutController::class, 'store'])
        ->middleware(\App\Http\Middleware\AllowFreeModeForPayments::class);
});


/*
|--------------------------------------------------------------------------
| Communications & Chat API Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified.ensure'])->prefix('api/communications')->name('communications.')->group(function () {
    Route::get('/chats', [App\Http\Controllers\CommunicationsController::class, 'chats']);
    Route::get('/{id}/{type}/messages', [App\Http\Controllers\CommunicationsController::class, 'getMessages']);
    Route::post('/{id}/{type}/send', [App\Http\Controllers\CommunicationsController::class, 'sendMessage']);
    Route::post('/ai/new-chat', [App\Http\Controllers\CommunicationsController::class, 'createNewAiChat']);
    Route::post('/tickets/create', [App\Http\Controllers\CommunicationsController::class, 'createNewTicket']);
    Route::patch('/{id}/{type}/rename', [App\Http\Controllers\CommunicationsController::class, 'renameChat']);
    Route::delete('/{id}/{type}/messages/{messageId}', [App\Http\Controllers\CommunicationsController::class, 'deleteMessage']);
    Route::delete('/{id}/{type}', [App\Http\Controllers\CommunicationsController::class, 'deleteChat']);
});

Route::middleware(['auth', 'verified.ensure'])->prefix('api/community')->name('community.')->group(function () {
    Route::get('/', [App\Http\Controllers\CommunityController::class, 'index'])->name('index');
    Route::get('/{community}/messages', [App\Http\Controllers\CommunityController::class, 'messages'])->name('messages');
    Route::post('/{community}/send', [App\Http\Controllers\CommunityController::class, 'send'])->name('send');
    Route::delete('/{community}/messages/{message}', [App\Http\Controllers\CommunityController::class, 'deleteMessage'])->name('messages.delete');
    Route::post('/{community}/messages/{message}/pin', [App\Http\Controllers\CommunityController::class, 'pinMessage'])->name('messages.pin');
    Route::post('/{community}/unpin', [App\Http\Controllers\CommunityController::class, 'unpinMessage'])->name('unpin');
    Route::post('/{community}/mute', [App\Http\Controllers\CommunityController::class, 'muteMember'])->name('mute');
    Route::post('/{community}/unmute', [App\Http\Controllers\CommunityController::class, 'unmuteMember'])->name('unmute');
});

Route::middleware(['auth', 'verified.ensure'])->group(function () {
    // Admin ticket actions
    Route::post('admin/tickets/{ticket}/reply', [ChatController::class, 'adminReply'])->name('admin.tickets.reply');
    Route::post('admin/tickets/{ticket}/resolve', [ChatController::class, 'resolveTicket'])->name('admin.tickets.resolve');
    Route::post('admin/tickets/{ticket}/close', [ChatController::class, 'closeTicket'])->name('admin.tickets.close');

    // Student ticket actions
    Route::post('tickets/{ticket}/reply', [ChatController::class, 'studentReply'])->name('student.tickets.reply');
    Route::post('tickets/{ticket}/ai-reply', [ChatController::class, 'aiReply'])->name('tickets.ai-reply');

    // Shared: get ticket messages (for both admin and student)
    Route::get('tickets/{ticket}/messages', [ChatController::class, 'ticketMessages'])->name('tickets.messages');
});


/*
|--------------------------------------------------------------------------
| Groq AI Chat API
|--------------------------------------------------------------------------
*/
Route::post('/api/chat', [GroqChatController::class, 'chat'])
    ->name('api.chat')
    ->middleware('throttle:groq-chat');
Route::post('/api/chat/clear', [GroqChatController::class, 'clearHistory'])
    ->name('api.chat.clear')
    ->middleware('throttle:groq-chat');
Route::post('/api/chat/clear-ban', [GroqChatController::class, 'clearBan'])
    ->name('api.chat.clear-ban')
    ->middleware('throttle:groq-chat');


/*
|--------------------------------------------------------------------------
| نظام مهام الموظفين الداخلي (Staff Task Tracker)
|--------------------------------------------------------------------------
| منفصل تماماً عن حسابات الطلاب/الأدمن: حارس مصادقة (guard) وجدول مستخدمين
| مستقلان بالكامل (StaffMember على guard 'staff')، حتى موظف الأداء
| (monitor) ما بيقدر يوصل لأي جزء من لوحة تحكم الموقع أو العكس.
*/
use App\Http\Controllers\Staff\StaffAuthController;
use App\Http\Controllers\Staff\StaffTaskController;
use App\Http\Controllers\Staff\StaffManageController;
use App\Http\Controllers\Staff\StaffPerformanceController;

Route::prefix('staff')->name('staff.')->group(function () {
    Route::get('login', [StaffAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [StaffAuthController::class, 'login'])->name('login.attempt');
    Route::post('logout', [StaffAuthController::class, 'logout'])->name('logout');

    Route::middleware('auth:staff')->group(function () {
        // مهامي - لكل موظف بغض النظر عن دوره
        Route::get('tasks', [StaffTaskController::class, 'index'])->name('tasks.index');
        Route::post('tasks/reorder', [StaffTaskController::class, 'reorder'])->name('tasks.reorder');
        Route::get('tasks/{task}', [StaffTaskController::class, 'show'])->name('tasks.show');
        Route::post('tasks/{task}/start', [StaffTaskController::class, 'startWork'])->name('tasks.start');
        Route::post('tasks/{task}/move', [StaffTaskController::class, 'move'])->name('tasks.move');
        Route::post('tasks/{task}/submit', [StaffTaskController::class, 'submit'])->name('tasks.submit');
        Route::delete('tasks/{task}/submission-file', [StaffTaskController::class, 'deleteSubmissionFile'])->name('tasks.submission-file.delete');
        Route::post('tasks/{task}/comments', [StaffTaskController::class, 'addComment'])->name('tasks.comments.store');

        Route::get('notifications/latest', [\App\Http\Controllers\Staff\StaffNotificationController::class, 'latest'])->name('notifications.latest');
        Route::post('notifications/mark-read', [\App\Http\Controllers\Staff\StaffNotificationController::class, 'markRead'])->name('notifications.mark-read');

        // شات الفريق الجماعي - كل الموظفين مع بعض
        Route::get('team-chat', [\App\Http\Controllers\Staff\StaffTeamChatController::class, 'index'])->name('team-chat.index');
        Route::get('team-chat/messages', [\App\Http\Controllers\Staff\StaffTeamChatController::class, 'messages'])->name('team-chat.messages');
        Route::post('team-chat/send', [\App\Http\Controllers\Staff\StaffTeamChatController::class, 'send'])->name('team-chat.send');
        Route::delete('team-chat/{message}', [\App\Http\Controllers\Staff\StaffTeamChatController::class, 'destroy'])->name('team-chat.destroy');
        Route::get('team-chat/call', [\App\Http\Controllers\Staff\StaffTeamChatController::class, 'callStatus'])->name('team-chat.call.status');
        Route::post('team-chat/call/start', [\App\Http\Controllers\Staff\StaffTeamChatController::class, 'callStart'])->name('team-chat.call.start');
        Route::post('team-chat/call/end', [\App\Http\Controllers\Staff\StaffTeamChatController::class, 'callEnd'])->name('team-chat.call.end');

        // الرسائل الخاصة (1-on-1) بين أي موظفين
        Route::get('messages', [\App\Http\Controllers\Staff\StaffDirectMessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{staffMember}', [\App\Http\Controllers\Staff\StaffDirectMessageController::class, 'show'])->name('messages.show');
        Route::get('messages/{staffMember}/fetch', [\App\Http\Controllers\Staff\StaffDirectMessageController::class, 'messages'])->name('messages.fetch');
        Route::post('messages/{staffMember}/send', [\App\Http\Controllers\Staff\StaffDirectMessageController::class, 'send'])->name('messages.send');
        Route::delete('messages/message/{message}', [\App\Http\Controllers\Staff\StaffDirectMessageController::class, 'destroy'])->name('messages.destroy');
        Route::get('messages/{staffMember}/call', [\App\Http\Controllers\Staff\StaffDirectMessageController::class, 'callStatus'])->name('messages.call.status');
        Route::post('messages/{staffMember}/call/start', [\App\Http\Controllers\Staff\StaffDirectMessageController::class, 'callStart'])->name('messages.call.start');
        Route::post('messages/{staffMember}/call/end', [\App\Http\Controllers\Staff\StaffDirectMessageController::class, 'callEnd'])->name('messages.call.end');

        Route::post('profile/status', [\App\Http\Controllers\Staff\StaffProfileController::class, 'updateStatus'])->name('profile.status');
        Route::get('profile', [\App\Http\Controllers\Staff\StaffProfileController::class, 'edit'])->name('profile.edit');
        Route::post('profile', [\App\Http\Controllers\Staff\StaffProfileController::class, 'update'])->name('profile.update');
        Route::post('profile/password', [\App\Http\Controllers\Staff\StaffProfileController::class, 'updatePassword'])->name('profile.password');

        // الاجتماعات - أي موظف يشوف اجتماعاته، والجدولة/الإلغاء للمدير فقط
        Route::get('meetings', [\App\Http\Controllers\Staff\StaffMeetingController::class, 'index'])->name('meetings.index');

        // عرض إدارة المهام - للمدير وفاحص الجودة (مراقب الأداء) عشان يراجع
        // مهام الكل، بس بدون صلاحية الإضافة/الاعتماد/الحذف (تظل حصراً للمدير)
        Route::middleware('staff.role:manager,monitor')->group(function () {
            Route::get('manage', [StaffManageController::class, 'index'])->name('manage.index');
        });

        // تعيين واعتماد المهام - للمدير فقط
        Route::middleware('staff.role:manager')->group(function () {
            Route::post('manage', [StaffManageController::class, 'store'])->name('manage.store');
            Route::put('manage/{task}', [StaffManageController::class, 'update'])->name('manage.update');
            Route::post('manage/{task}/approve', [StaffManageController::class, 'approve'])->name('manage.approve');
            Route::post('manage/{task}/reject', [StaffManageController::class, 'reject'])->name('manage.reject');
            Route::post('manage/{task}/remind', [StaffManageController::class, 'remind'])->name('manage.remind');
            Route::delete('manage/{task}', [StaffManageController::class, 'destroy'])->name('manage.destroy');
            Route::post('manage/purge-files', [StaffManageController::class, 'purgeAllFiles'])->name('manage.purge-files');

            Route::post('meetings', [\App\Http\Controllers\Staff\StaffMeetingController::class, 'store'])->name('meetings.store');
            Route::delete('meetings/{meeting}', [\App\Http\Controllers\Staff\StaffMeetingController::class, 'destroy'])->name('meetings.destroy');

            Route::post('team-chat/purge-files', [\App\Http\Controllers\Staff\StaffTeamChatController::class, 'purgeAllFiles'])->name('team-chat.purge-files');
        });

        // لوحة الأداء وبيانات الفريق - للمدير ومراقب الأداء
        Route::middleware('staff.role:manager,monitor')->group(function () {
            Route::get('performance', [StaffPerformanceController::class, 'index'])->name('performance');
            Route::get('team', [\App\Http\Controllers\Staff\StaffTeamController::class, 'index'])->name('team.index');
            Route::put('team/{target}', [\App\Http\Controllers\Staff\StaffTeamController::class, 'update'])->name('team.update');
        });

        // الأرشيف - الوصول محكوم من داخل الكونترولر نفسه (canAccessArchive):
        // المدير دايماً، وأي موظف عادي مُنح صلاحية can_access_archive صراحة
        Route::get('archive', [\App\Http\Controllers\Staff\StaffArchiveController::class, 'index'])->name('archive.index');
        Route::post('archive', [\App\Http\Controllers\Staff\StaffArchiveController::class, 'store'])->name('archive.store');
        Route::put('archive/{document}', [\App\Http\Controllers\Staff\StaffArchiveController::class, 'update'])->name('archive.update');
        Route::delete('archive/{document}', [\App\Http\Controllers\Staff\StaffArchiveController::class, 'destroy'])->name('archive.destroy');
        Route::post('archive/categories', [\App\Http\Controllers\Staff\StaffArchiveController::class, 'storeCategory'])->name('archive.categories.store');
        Route::put('archive/categories/{category}', [\App\Http\Controllers\Staff\StaffArchiveController::class, 'updateCategory'])->name('archive.categories.update');
        Route::delete('archive/categories/{category}', [\App\Http\Controllers\Staff\StaffArchiveController::class, 'destroyCategory'])->name('archive.categories.destroy');
        Route::post('archive/categories/{category}/share', [\App\Http\Controllers\Staff\StaffArchiveController::class, 'shareFolder'])->name('archive.categories.share');

        // الطلبات المتوفرة حالياً (تذاكر الخدمات) - الوصول محكوم من داخل
        // الكونترولر (canViewTickets/canClaimTickets)، نفس نمط الأرشيف
        Route::get('tickets', [\App\Http\Controllers\Staff\StaffServiceTicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/{ticket}', [\App\Http\Controllers\Staff\StaffServiceTicketController::class, 'show'])->name('tickets.show');
        Route::post('tickets/{ticket}/claim', [\App\Http\Controllers\Staff\StaffServiceTicketController::class, 'claim'])->name('tickets.claim');
        Route::post('tickets/{ticket}/release', [\App\Http\Controllers\Staff\StaffServiceTicketController::class, 'release'])->name('tickets.release');
        Route::post('tickets/{ticket}/submit', [\App\Http\Controllers\Staff\StaffServiceTicketController::class, 'submit'])->name('tickets.submit');
        Route::post('tickets/{ticket}/submit/undo', [\App\Http\Controllers\Staff\StaffServiceTicketController::class, 'undoSubmission'])->name('tickets.submit.undo');
        Route::delete('tickets/{ticket}/deliverables/{index}', [\App\Http\Controllers\Staff\StaffServiceTicketController::class, 'deleteDeliverable'])->whereNumber('index')->name('tickets.deliverables.delete');
    });
});
