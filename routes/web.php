<?php

use App\Http\Controllers\AccountVerificationController;
use App\Http\Controllers\Admin\AdminAdminController;
use App\Http\Controllers\Admin\AdminAiController;
use App\Http\Controllers\Admin\AdminAnnouncementController;
use App\Http\Controllers\Admin\AdminCommunityController;
use App\Http\Controllers\Admin\AdminContactMessageController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminFinanceController;
use App\Http\Controllers\Admin\AdminFinancialSupportController;
use App\Http\Controllers\Admin\AdminFundGovernanceController;
use App\Http\Controllers\Admin\AdminFundOperationsController;
use App\Http\Controllers\Admin\AdminLandingController;
use App\Http\Controllers\Admin\AdminMeetController;
use App\Http\Controllers\Admin\AdminOfficialDocumentController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminPrivacyPolicyController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AdminProjectAutomationController;
use App\Http\Controllers\Admin\AdminProjectIntegrationController;
use App\Http\Controllers\Admin\AdminProjectSupportController;
use App\Http\Controllers\Admin\AdminScholarshipController;
use App\Http\Controllers\Admin\AdminServiceTicketController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminStaffController;
use App\Http\Controllers\Admin\AdminStudentController;
use App\Http\Controllers\Admin\AdminTeamChatController;
use App\Http\Controllers\Admin\AdminTestimonialController;
use App\Http\Controllers\Admin\AdminTicketController;
use App\Http\Controllers\Admin\AdminXpController;
use App\Http\Controllers\Admin\AdminXpRedemptionController;
use App\Http\Controllers\Admin\AnnouncementRichTextUploadController;
use App\Http\Controllers\Admin\ScholarshipRichTextUploadController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Api\Mobile\QrLoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CommunicationsController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DashboardApiController;
use App\Http\Controllers\FinancialSupportController;
use App\Http\Controllers\GroqChatController;
use App\Http\Controllers\GuestAnnouncementController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\MeetController;
use App\Http\Controllers\OfficialDocumentRequestController;
use App\Http\Controllers\ProjectApplicantController;
use App\Http\Controllers\ProjectSupportController;
use App\Http\Controllers\ScholarshipProcessController;
use App\Http\Controllers\Staff\StaffArchiveController;
use App\Http\Controllers\Staff\StaffAuthController;
use App\Http\Controllers\Staff\StaffDirectMessageController;
use App\Http\Controllers\Staff\StaffManageController;
use App\Http\Controllers\Staff\StaffMeetingController;
use App\Http\Controllers\Staff\StaffNotificationController;
use App\Http\Controllers\Staff\StaffPerformanceController;
use App\Http\Controllers\Staff\StaffProfileController;
use App\Http\Controllers\Staff\StaffServiceTicketController;
use App\Http\Controllers\Staff\StaffTaskController;
use App\Http\Controllers\Staff\StaffTeamChatController;
use App\Http\Controllers\Staff\StaffTeamController;
use App\Http\Controllers\Staff\TaskStudentController;
use App\Http\Controllers\StudentAnnouncementController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentDocumentDownloadController;
use App\Http\Controllers\StudentScholarshipCheckoutController;
use App\Http\Controllers\UiTranslationController;
use App\Http\Controllers\UserApplicationController;
use App\Http\Controllers\VerifyEmailController;
use App\Http\Controllers\XpAttachmentController;
use App\Http\Middleware\AllowFreeModeForPayments;
use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureStaffActive;
use App\Models\Scholarship;
use App\Models\Setting;
use App\Models\StaffMember;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
    $testimonials = Testimonial::active()->latest()->get();
    $teamMembers = User::admins()->where('status', 'active')->where('show_on_team', true)->get()
        ->concat(StaffMember::where('status', 'active')->where('show_on_site', true)->get());

    $stats = [
        'students' => User::where('role', 'student')->count(),
        'scholarships' => Scholarship::where('status', 'active')->count(),
        'successStories' => Testimonial::where('status', 'approved')->count(),
        'countries' => Scholarship::whereNotNull('country')->distinct('country')->count('country'),
        'universities' => Scholarship::whereNotNull('university')->distinct('university')->count('university'),
        'avgRating' => Testimonial::where('status', 'approved')->avg('rating'),
    ];

    $setting = Setting::firstOrCreate(['id' => 1]);

    return view('home', compact('testimonials', 'teamMembers', 'stats', 'setting'));
})->name('home');

Route::get('/login', function () {
    return view('auth.login');
})->name('login')->middleware('guest');

Route::post('/login', [AuthController::class, 'login']);

Route::post('/qr-login/{token}/consume', [QrLoginController::class, 'consumeWeb'])
    ->middleware(['guest', 'throttle:30,1'])
    ->name('qr-login.consume');

Route::post('/locale/{locale}', function (Request $request, string $locale) {
    if (in_array($locale, ['ar', 'en'], true) && Setting::get('language_switch_enabled', true)) {
        $request->session()->put('locale', $locale);
    }

    return back();
})->name('locale.switch');

Route::post('/locale-content', UiTranslationController::class)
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
    $campaignXpGift = Setting::get('campaign_banner_xp_gift');

    return view('auth.register', compact('campaignXpGift'));
})->name('register')->middleware('guest');

Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/student-documents/{document}/download', StudentDocumentDownloadController::class)->middleware('auth')->name('student-documents.download');
Route::get('/xp-attachments/{message}', XpAttachmentController::class)->middleware(['auth', 'signed'])->name('xp-attachments.download');

// Forgot / reset password
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// Email verification (6-digit code)
Route::get('/email/verify-code', [VerifyEmailController::class, 'showCodeForm'])
    ->name('verification.code.form');
Route::post('/email/verify-code', [VerifyEmailController::class, 'verifyCode'])
    ->name('verification.code.verify')
    ->middleware('throttle:10,1');
Route::post('/email/resend-code', [VerifyEmailController::class, 'resendCode'])
    ->name('verification.code.resend')
    ->middleware('throttle:3,5');

// Google OAuth
require __DIR__.'/google.php';

// Guest pages (Pre-login)
Route::get('/scholarships', [GuestController::class, 'scholarships'])->name('guest.scholarships');
Route::get('/scholarships/{scholarship}', [GuestController::class, 'scholarshipShow'])->name('guest.scholarships.show');
Route::get('/about', [GuestController::class, 'about'])->name('guest.about');
Route::get('/services', [GuestController::class, 'services'])->name('guest.services');
Route::get('/services/official-documents', [GuestController::class, 'documentServices'])->name('guest.services.documents');
Route::get('/contact', [GuestController::class, 'contact'])->name('guest.contact');
Route::post('/contact', [GuestController::class, 'submitContact'])->middleware('throttle:contact-form')->name('guest.contact.submit');
Route::get('/project-support', [ProjectSupportController::class, 'index'])->name('support.projects.index');
Route::get('/project-support/rounds/{slug}', [ProjectSupportController::class, 'round'])->name('support.projects.round');
Route::get('/project-support/status', [ProjectApplicantController::class, 'access'])->name('support.projects.status.access');
Route::post('/project-support/status', [ProjectApplicantController::class, 'sendLink'])->middleware('throttle:project-status-link')->name('support.projects.status.link');
Route::get('/project-support/status/{application}', [ProjectApplicantController::class, 'show'])->middleware(['signed', 'throttle:project-status-read'])->name('support.projects.status');
Route::post('/project-support/status/{application}/reply', [ProjectApplicantController::class, 'reply'])->middleware(['signed', 'throttle:project-status-reply'])->name('support.projects.status.reply');
Route::get('/financial-support', [FinancialSupportController::class, 'index'])->name('support.funds.index');
Route::get('/financial-support/my-contributions', [FinancialSupportController::class, 'donorPortal'])->middleware('auth')->name('support.funds.portal');
Route::post('/financial-support/my-contributions/{donation}', [FinancialSupportController::class, 'updateDonation'])->middleware(['auth', 'throttle:6,1'])->name('support.funds.update');
Route::get('/financial-support/my-contributions/report/download', [FinancialSupportController::class, 'donorReport'])->middleware('auth')->name('support.funds.report');
Route::get('/financial-support/impact/{reference}/evidence', [FinancialSupportController::class, 'publicImpactEvidence'])->middleware('throttle:30,1')->name('support.funds.impact.evidence');
Route::get('/receipt/{reference}', [FinancialSupportController::class, 'receipt'])->middleware('throttle:30,1');
Route::get('/financial-support/guest-access', [FinancialSupportController::class, 'guestAccess'])->name('support.funds.guest.access');
Route::post('/financial-support/guest-access', [FinancialSupportController::class, 'sendGuestLink'])->middleware('throttle:guest-fund-link')->name('support.funds.guest.link');
Route::get('/financial-support/guest-contributions/{reference}', [FinancialSupportController::class, 'guestStatus'])->middleware(['signed', 'throttle:guest-fund-read'])->name('support.funds.guest.status');
Route::post('/financial-support/guest-contributions/{donation}/update', [FinancialSupportController::class, 'updateDonation'])->middleware(['signed', 'throttle:guest-fund-update'])->name('support.funds.guest.update');
Route::get('/financial-support/receipts/{reference}', [FinancialSupportController::class, 'receipt'])->name('support.funds.receipt')->middleware('throttle:30,1');
Route::get('/financial-support/campaigns/{campaign}', [FinancialSupportController::class, 'show'])->name('support.funds.show');
Route::post('/financial-support/campaigns/{campaign}', [FinancialSupportController::class, 'donate'])->name('support.funds.donate')->middleware('throttle:6,1');
Route::middleware('auth')->prefix('dashboard/fund-campaigns')->name('dashboard.funds.')->group(function () {
    Route::get('/', [FinancialSupportController::class, 'studentCampaigns'])->name('index');
    Route::post('/', [FinancialSupportController::class, 'storeStudentCampaign'])->name('store')->middleware('throttle:6,1');
    Route::post('{campaign}/amend', [FinancialSupportController::class, 'amend'])->name('amend');
});
Route::get('/project-support/resume/{token}', [ProjectSupportController::class, 'index'])->name('support.projects.resume')->middleware('throttle:30,1');
Route::post('/project-support', [ProjectSupportController::class, 'store'])->name('support.projects.store')->middleware('throttle:6,1');
Route::view('/privacy-policy', 'guest.privacy-policy')->name('guest.privacy-policy');

// صفحة إعلان عامة قابلة للمشاركة مع أي زائر - نفس الرابط لكل الطلاب والزوار
Route::get('/announcements', [GuestAnnouncementController::class, 'index'])->name('guest.announcements.index');
Route::get('/announcements/{announcement}', [GuestAnnouncementController::class, 'show'])->name('guest.announcements.show');

// اللقاءات الإرشادية - قابلة للمشاركة والتصفح للجميع، رابط الانضمام الفعلي
// بيضل مخفي لحد ما الطالب يسجّل دخول ويحجز مقعد (حجز/إلغاء تحت مسار dashboard)
Route::get('/meets', [MeetController::class, 'index'])->name('guest.meets.index');
Route::get('/meets/{meet}', [MeetController::class, 'show'])->name('guest.meets.show');

/*
|--------------------------------------------------------------------------
| Admin Routes (لوحة تحكم المدراء والصلاحيات المخصصة)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth', EnsureAdministrator::class])->name('admin.')->group(function () {
    Route::get('/', AdminLandingController::class)->name('entry');

    Route::middleware('check.permission:financial-support')->prefix('financial-support')->name('funds.')->controller(AdminFinancialSupportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('security', 'security')->name('security');
        Route::post('security', 'activateSecurity')->name('security.activate')->middleware('throttle:6,1');
        Route::post('settings', 'settings')->name('settings');
        Route::post('student-overrides', 'studentOverride')->name('student-overrides.store');
        Route::post('student-overrides/{override}/revoke', 'revokeStudentOverride')->name('student-overrides.revoke');
        Route::post('campaigns', 'storeCampaign')->name('campaigns.store');
        Route::put('campaigns/{campaign}', 'updateCampaign')->name('campaigns.update');
        Route::get('donations/{donation}', 'donation')->name('donations.show');
        Route::put('methods/{method}', 'updateMethod')->name('methods.update');
        Route::put('accounts/{account}', 'updateAccount')->name('accounts.update');
        Route::post('campaigns/{campaign}/milestones', 'milestone')->name('campaigns.milestones');
        Route::post('donations/{donation}/approve', 'approve')->name('donations.approve');
        Route::post('donations/{donation}/review', 'reviewDonation')->name('donations.review');
        Route::post('donations/{donation}/duplicate', 'resolveDuplicate')->name('donations.duplicate');
        Route::post('donations/{donation}/refund', 'refund')->name('donations.refund');
        Route::post('donations/{donation}/allocate', 'allocate')->name('donations.allocate');
        Route::get('donations/{donation}/evidence', 'evidence')->name('donations.evidence')->middleware('signed');
        Route::post('methods', 'storeMethod')->name('methods.store');
        Route::post('accounts', 'storeAccount')->name('accounts.store');
        Route::post('holds', 'hold')->name('holds.store');
        Route::post('holds/{hold}/remove', 'removeHold')->name('holds.remove');
        Route::post('amendments/{amendment}', 'amendment')->name('amendments.review');
    });
    Route::middleware('check.permission:financial-support')->prefix('financial-support/operations')->name('funds.')->controller(AdminFundOperationsController::class)->group(function () {
        Route::get('/', 'index')->name('operations');
        Route::post('pledges/{pledge}/status', 'pledgeStatus')->name('pledges.status');
        Route::put('matching/{program}', 'updateMatching')->name('matching.update');
        Route::get('report', 'report')->name('report');
        Route::post('allocations/{allocation}/spend', 'spend')->name('allocations.spend');
        Route::post('allocations/{allocation}/impact', 'impact')->name('allocations.impact');
        Route::post('impact/{impact}/publish', 'publishImpact')->name('impact.publish');
        Route::get('evidence/{type}/{record}', 'evidence')->name('operations.evidence')->middleware('signed');
        Route::post('reconciliations', 'reconcile')->name('reconcile');
        Route::post('pledges', 'pledge')->name('pledges.store');
        Route::post('matching', 'matching')->name('matching.store');
        Route::post('donations/{donation}/link', 'link')->name('donations.link');
    });
    Route::middleware('check.permission:financial-support')->prefix('financial-support/governance')->name('funds.')->controller(AdminFundGovernanceController::class)->group(function () {
        Route::get('/', 'index')->name('governance');
        Route::get('audit/export', 'auditExport')->name('audit.export');
        Route::post('donors', 'donor')->name('donors.store');
        Route::get('donors/{donor}', 'donorDetails')->name('donors.show');
        Route::put('donors/{donor}', 'donor')->name('donors.update');
        Route::post('campaigns/{campaign}/updates', 'update')->name('campaigns.updates');
        Route::post('campaigns/{campaign}/partners', 'partner')->name('campaigns.partners');
        Route::get('campaigns/{campaign}/documents/{document}', 'campaignDocument')->name('campaigns.documents')->middleware('signed');
        Route::post('donations/{donation}/receipts', 'receipt')->name('donations.receipts');
    });

    Route::middleware('check.permission:project-support,project-review')->prefix('project-support')->name('projects.')->group(function () {
        Route::get('/', [AdminProjectSupportController::class, 'index'])->name('index');
        Route::get('export', [AdminProjectSupportController::class, 'export'])->name('export');
        Route::post('integrations', [AdminProjectIntegrationController::class, 'store'])->name('integrations.store');
        Route::post('integrations/{integration}/toggle', [AdminProjectIntegrationController::class, 'toggle'])->name('integrations.toggle');
        Route::post('automations', [AdminProjectAutomationController::class, 'store'])->name('automations.store');
        Route::post('automations/{rule}/toggle', [AdminProjectAutomationController::class, 'toggle'])->name('automations.toggle');
        Route::post('saved-views', [AdminProjectSupportController::class, 'saveView'])->name('views.store');
        Route::delete('saved-views/{view}', [AdminProjectSupportController::class, 'deleteView'])->name('views.destroy');
        Route::post('bulk', [AdminProjectSupportController::class, 'bulk'])->name('bulk');
        Route::post('settings', [AdminProjectSupportController::class, 'settings'])->name('settings');
        Route::post('rounds', [AdminProjectSupportController::class, 'round'])->name('rounds.store');
        Route::put('rounds/{round}', [AdminProjectSupportController::class, 'updateRound'])->name('rounds.update');
        Route::get('{application}', [AdminProjectSupportController::class, 'show'])->name('show');
        Route::put('{application}', [AdminProjectSupportController::class, 'update'])->name('update');
        Route::delete('{application}', [AdminProjectSupportController::class, 'destroy'])->name('destroy');
        Route::post('{application}/notes', [AdminProjectSupportController::class, 'note'])->name('notes.store');
        Route::post('{application}/reviews', [AdminProjectSupportController::class, 'review'])->name('reviews.store');
        Route::post('{application}/contacts', [AdminProjectSupportController::class, 'contact'])->name('contacts.store');
        Route::post('{application}/merge', [AdminProjectSupportController::class, 'merge'])->name('merge');
        Route::post('{application}/support', [AdminProjectSupportController::class, 'support'])->name('support');
        Route::post('{application}/milestones', [AdminProjectSupportController::class, 'milestone'])->name('milestones.store');
        Route::post('{application}/milestones/{milestone}', [AdminProjectSupportController::class, 'completeMilestone'])->name('milestones.complete');
        Route::post('{application}/activities', [AdminProjectSupportController::class, 'activity'])->name('activities.store');
        Route::post('{application}/outcomes', [AdminProjectSupportController::class, 'outcome'])->name('outcomes.store');
        Route::post('{application}/move', [AdminProjectSupportController::class, 'move'])->name('move');
        Route::get('{application}/attachments/{attachment}', [AdminProjectSupportController::class, 'download'])->name('attachments.download')->middleware('signed');
    });
    Route::middleware('check.permission:scholarships-process')->group(function () {
        Route::get('scholarships/{scholarship}/process-access', [ScholarshipProcessController::class, 'index'])->name('scholarships.process.index');
        Route::put('scholarships/{scholarship}/process-access', [ScholarshipProcessController::class, 'update'])->name('scholarships.process.update');
        Route::post('scholarships/{scholarship}/process-access/{student}', [ScholarshipProcessController::class, 'grant'])->name('scholarships.process.grant');
    });
    Route::middleware('check.permission:ai-manage')->prefix('ai')->name('ai.')->group(function () {
        Route::get('/', [AdminAiController::class, 'index'])->name('index');
        Route::put('/', [AdminAiController::class, 'update'])->name('update');
        Route::post('knowledge', [AdminAiController::class, 'storeKnowledge'])->name('knowledge.store');
        Route::put('knowledge/{entry}', [AdminAiController::class, 'updateKnowledge'])->name('knowledge.update');
        Route::delete('knowledge/{entry}', [AdminAiController::class, 'destroyKnowledge'])->name('knowledge.destroy');
    });
    Route::middleware('check.permission:students')->group(function () {
        Route::get('verifications', [AccountVerificationController::class, 'index'])->name('verifications.index');
        Route::post('verifications/settings', [AccountVerificationController::class, 'settings'])->name('verifications.settings');
        Route::post('verifications/{student}', [AccountVerificationController::class, 'review'])->name('verifications.review');
    });
    Route::post('task-student-access/{task}', [TaskStudentController::class, 'grant'])->name('tasks.student.grant');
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
    Route::get('/search', [SearchController::class, 'globalSearch'])->name('search');

    // ملفي الشخصي (بيانات + كلمة مرور) - متاح لأي أدمن مسجّل دخول لحسابه هو
    // فقط، بغض النظر عن صلاحياته؛ لا علاقة له بصفحة "المدراء والصلاحيات"
    // اللي محصورة بصلاحية admins لإدارة حسابات الآخرين.
    Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');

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

        Route::get('contact-messages', [AdminContactMessageController::class, 'index'])->name('contact-messages.index');
        Route::patch('contact-messages/{contactMessage}/status', [AdminContactMessageController::class, 'updateStatus'])->name('contact-messages.status');
        Route::delete('contact-messages', [AdminContactMessageController::class, 'destroyAll'])->name('contact-messages.destroy-all');
        Route::delete('contact-messages/{contactMessage}', [AdminContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
    });

    // 6️⃣.5 المجتمعات (Communities)
    Route::middleware(['check.permission:communities,support'])->group(function () {
        Route::resource('communities', AdminCommunityController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('communities/{community}/toggle', [AdminCommunityController::class, 'toggleStatus'])->name('communities.toggle');
    });

    // 6️⃣.55 استخراج الأوراق الرسمية (المستندات المتاحة للطلب)
    Route::middleware(['check.permission:official-documents,support'])->group(function () {
        Route::post('official-documents/settings', [AdminOfficialDocumentController::class, 'settings'])->name('official-documents.settings');
        Route::post('official-documents/destinations', [AdminOfficialDocumentController::class, 'storeDestination'])->name('official-documents.destinations.store');
        Route::put('official-documents/destinations/{destination}', [AdminOfficialDocumentController::class, 'updateDestination'])->name('official-documents.destinations.update');
        Route::delete('official-documents/destinations/{destination}', [AdminOfficialDocumentController::class, 'destroyDestination'])->name('official-documents.destinations.destroy');
        Route::resource('official-documents', AdminOfficialDocumentController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('official-documents/{official_document}/toggle', [AdminOfficialDocumentController::class, 'toggleStatus'])->name('official-documents.toggle');
    });

    // 6️⃣.56 لوحة الإعلانات (تظهر بأعلى لوحة تحكم الطالب)
    Route::middleware(['check.permission:announcements,support'])->group(function () {
        Route::resource('announcements', AdminAnnouncementController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('announcements/{announcement}/toggle', [AdminAnnouncementController::class, 'toggleStatus'])->name('announcements.toggle');
        Route::post('announcements/rich-text/upload-image', [AnnouncementRichTextUploadController::class, 'uploadImage'])->name('announcements.rich-text.upload-image');
    });

    // 6️⃣.57 اللقاءات الإرشادية (طلاب سافروا يشاركوا تجربتهم) - حجز مقاعد وتتبع حضور
    Route::middleware(['check.permission:meets'])->group(function () {
        Route::resource('meets', AdminMeetController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('meets/{meet}/reservations', [AdminMeetController::class, 'reservations'])->name('meets.reservations');
        Route::post('meets/{meet}/send-reminder', [AdminMeetController::class, 'sendReminder'])->name('meets.send-reminder');
        Route::patch('meets/reservations/{reservation}/attendance', [AdminMeetController::class, 'updateAttendance'])->name('meets.reservations.attendance');
    });

    // 6️⃣.6 التحكم بنقاط XP للطلاب
    Route::middleware(['check.permission:xp'])->group(function () {
        Route::post('xp/settings', [AdminXpController::class, 'settings'])->name('xp.settings');
        Route::get('xp', [AdminXpController::class, 'index'])->name('xp.index');
        Route::post('xp/{student}/adjust', [AdminXpController::class, 'adjust'])->name('xp.adjust');
    });

    // 6️⃣.7 إدارة طلبات استبدال نقاط XP (متجر الخدمات)
    Route::middleware(['check.permission:xp-requests'])->group(function () {
        Route::get('xp-redemptions', [AdminXpRedemptionController::class, 'index'])->name('xp-redemptions.index');
        Route::get('xp-redemptions/{redemptionRequest}', [AdminXpRedemptionController::class, 'show'])->name('xp-redemptions.show');
        Route::patch('xp-redemptions/{redemptionRequest}', [AdminXpRedemptionController::class, 'updateStatus'])->name('xp-redemptions.update-status');
        Route::post('xp-redemptions/services', [AdminXpRedemptionController::class, 'storeService'])->name('xp-redemptions.services.store');
        Route::patch('xp-redemptions/services/{service}', [AdminXpRedemptionController::class, 'updateService'])->name('xp-redemptions.services.update');
        Route::patch('xp-redemptions/{redemptionRequest}/title', [AdminXpRedemptionController::class, 'updateTitle'])->name('xp-redemptions.title');
        Route::post('xp-redemptions/{redemptionRequest}/messages', [AdminXpRedemptionController::class, 'storeMessage'])->name('xp-redemptions.messages.store');
        Route::delete('xp-redemptions/messages/{message}', [AdminXpRedemptionController::class, 'destroyMessage'])->name('xp-redemptions.messages.destroy');
    });

    // 6️⃣.8 تذاكر خدمات الطلاب (تقديمات/سيرة ذاتية/خطابات تُنجَز يدوياً من الفريق)
    Route::middleware(['check.permission:service-tickets'])->group(function () {
        Route::get('service-tickets', [AdminServiceTicketController::class, 'index'])->name('service-tickets.index');
        Route::get('service-tickets/{ticket}', [AdminServiceTicketController::class, 'show'])->name('service-tickets.show');
        Route::post('service-tickets', [AdminServiceTicketController::class, 'store'])->name('service-tickets.store');
        Route::patch('service-tickets/{ticket}/assign', [AdminServiceTicketController::class, 'assign'])->name('service-tickets.assign');
        Route::post('service-tickets/{ticket}/approve', [AdminServiceTicketController::class, 'approve'])->name('service-tickets.approve');
        Route::post('service-tickets/{ticket}/reject', [AdminServiceTicketController::class, 'reject'])->name('service-tickets.reject');
        Route::patch('service-tickets/{ticket}', [AdminServiceTicketController::class, 'update'])->name('service-tickets.update');
        Route::delete('service-tickets/{ticket}', [AdminServiceTicketController::class, 'destroy'])->name('service-tickets.destroy');
        Route::post('service-tickets/purge-files', [AdminServiceTicketController::class, 'purgeAllFiles'])->name('service-tickets.purge-files');
    });

    // 7️⃣ إدارة المدراء والصلاحيات + الإعدادات العامة
    Route::middleware(['check.permission:admins'])->group(function () {
        Route::resource('admins', AdminAdminController::class);
        Route::resource('settings', AdminSettingsController::class)->only(['index', 'update']);
        Route::get('/privacy-policy', [AdminPrivacyPolicyController::class, 'edit'])->name('privacy-policy.edit');
        Route::put('/privacy-policy', [AdminPrivacyPolicyController::class, 'update'])->name('privacy-policy.update');
    });

    // 8️⃣ إدارة حسابات نظام مهام الموظفين الداخلي (منفصل تماماً عن حسابات
    // الأدمن/الطلاب - هاي بس صفحة إنشاء/تعديل الحسابات، تسجيل الدخول
    // والاستخدام الفعلي يصير من /staff بحارس مختلف بالكامل)
    Route::middleware(['check.permission:staff-accounts'])->group(function () {
        Route::resource('staff', AdminStaffController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('staff/{staff}/tasks-report', [AdminStaffController::class, 'exportTasksReport'])->name('staff.tasks-report');
    });

    // 8️⃣.5 إدارة الشؤون المالية والميزانية - محصورة بمن يمنحه المدير العام
    // صلاحية "financial-reports" صراحة، تماماً متل بقية الصلاحيات المخصصة
    Route::middleware(['check.permission:financial-reports'])->prefix('finance')->name('finance.')->group(function () {
        Route::get('/', [AdminFinanceController::class, 'index'])->name('index');
        Route::get('transactions', [AdminFinanceController::class, 'transactions'])->name('transactions');
        Route::post('transactions', [AdminFinanceController::class, 'store'])->name('store');
        Route::put('transactions/{transaction}', [AdminFinanceController::class, 'update'])->name('update');
        Route::delete('transactions/{transaction}', [AdminFinanceController::class, 'destroy'])->name('destroy');
        Route::get('reports', [AdminFinanceController::class, 'reports'])->name('reports');
        Route::get('reports/export', [AdminFinanceController::class, 'exportReport'])->name('reports.export');
    });

    // متاح لأي أدمن مسجّل دخول (بدون شرط صلاحية staff-accounts) لأنه خاص
    // بحسابه الشخصي المرتبط هو، مش بإدارة حسابات الموظفين الآخرين
    Route::post('staff-bridge', [AdminStaffController::class, 'bridgeToTasks'])->name('staff.bridge');

    // شات المدراء الداخلي - متاح لأي حساب أدمن (التفعيل/الإيقاف نفسه محصور
    // بالمدير العام من صفحة الإعدادات، مش من هون)
    Route::get('team-chat', [AdminTeamChatController::class, 'index'])->name('team-chat.index');
    Route::get('team-chat/messages', [AdminTeamChatController::class, 'messages'])->name('team-chat.messages');
    Route::post('team-chat/send', [AdminTeamChatController::class, 'send'])->name('team-chat.send');
});

/*
|--------------------------------------------------------------------------
| Student Dashboard Routes
|--------------------------------------------------------------------------
*/
Route::prefix('dashboard')->middleware(['auth', 'verified.ensure', 'ensure.student'])->name('dashboard.')->group(function () {

    // Student Dashboard APIs
    Route::get('/my-tickets/api', [DashboardApiController::class, 'myTickets'])->name('my-tickets-api');
    Route::get('/my-favorites/api', [DashboardApiController::class, 'myFavorites'])->name('my-favorites-api');
    Route::get('/my-notifications/api', [DashboardApiController::class, 'myNotifications'])->name('my-notifications-api');
    Route::post('/notifications/read-all', [DashboardApiController::class, 'markAllNotificationsRead'])->name('notifications.read-all');

    Route::get('/student', [StudentDashboardController::class, 'student'])->name('student');
    Route::post('/qr-login/{token}/approve', [QrLoginController::class, 'approve'])
        ->middleware('throttle:30,1')
        ->name('qr-login.approve');
    Route::get('/scholarships', [StudentDashboardController::class, 'scholarships'])->name('scholarships');
    Route::get('/scholarships/{scholarship}', [StudentDashboardController::class, 'show'])->name('scholarships.show');
    Route::post('/scholarships/{scholarship}/favorite', [StudentDashboardController::class, 'toggleFavorite'])->name('scholarships.favorite');
    Route::post('/scholarships/match-scores', [StudentDashboardController::class, 'computeMatchScores'])->middleware('throttle:match-scores')->name('scholarships.match-scores');
    Route::post('/scholarships/{scholarship}/process-access', [ScholarshipProcessController::class, 'request'])->name('scholarships.process.request');
    Route::post('/verification-request', [AccountVerificationController::class, 'request'])->name('verification.request');
    Route::post('/xp-heartbeat', [StudentDashboardController::class, 'xpHeartbeat'])->middleware('throttle:xp-heartbeat')->name('xp-heartbeat');
    Route::get('/xp', [StudentDashboardController::class, 'xp'])->name('xp');
    Route::post('/xp/redeem', [StudentDashboardController::class, 'redeemXp'])->name('xp.redeem');
    Route::get('/xp/redemptions/{redemptionRequest}', [StudentDashboardController::class, 'xpRedemptionShow'])->name('xp-redemptions.show');
    Route::post('/xp/redemptions/{redemptionRequest}/messages', [StudentDashboardController::class, 'xpRedemptionMessage'])->name('xp-redemptions.messages.store');
    Route::post('/meets/{meet}/reserve', [MeetController::class, 'reserve'])->name('meets.reserve');
    Route::delete('/meets/{meet}/reserve', [MeetController::class, 'cancelReservation'])->name('meets.cancel');
    Route::get('/my-applications', [UserApplicationController::class, 'index'])->name('applications');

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
    Route::get('/announcements', [StudentAnnouncementController::class, 'index'])->name('announcements');
    Route::get('/document-requests', [OfficialDocumentRequestController::class, 'show'])->name('document-requests');
    Route::post('/document-requests', [OfficialDocumentRequestController::class, 'confirm'])->name('document-requests.submit');

    // Scholarship Premium Checkout (orders)
    Route::get('/scholarships/{scholarship}/pay', [StudentScholarshipCheckoutController::class, 'show'])
        ->middleware(AllowFreeModeForPayments::class)
        ->name('scholarships.pay');
    Route::post('/scholarships/{scholarship}/pay', [StudentScholarshipCheckoutController::class, 'store'])
        ->middleware(AllowFreeModeForPayments::class);
});

/*
|--------------------------------------------------------------------------
| Communications & Chat API Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified.ensure'])->prefix('api/communications')->name('communications.')->group(function () {
    Route::get('/chats', [CommunicationsController::class, 'chats']);
    Route::get('/{id}/{type}/messages', [CommunicationsController::class, 'getMessages']);
    Route::post('/{id}/{type}/send', [CommunicationsController::class, 'sendMessage']);
    Route::post('/ai/new-chat', [CommunicationsController::class, 'createNewAiChat']);
    Route::post('/tickets/create', [CommunicationsController::class, 'createNewTicket']);
    Route::patch('/{id}/{type}/rename', [CommunicationsController::class, 'renameChat']);
    Route::delete('/{id}/{type}/messages/{messageId}', [CommunicationsController::class, 'deleteMessage']);
    Route::delete('/{id}/{type}', [CommunicationsController::class, 'deleteChat']);
});

Route::middleware(['auth', 'verified.ensure'])->prefix('api/community')->name('community.')->group(function () {
    Route::get('/', [CommunityController::class, 'index'])->name('index');
    Route::get('/{community}/messages', [CommunityController::class, 'messages'])->name('messages');
    Route::post('/{community}/send', [CommunityController::class, 'send'])->name('send');
    Route::delete('/{community}/messages/{message}', [CommunityController::class, 'deleteMessage'])->name('messages.delete');
    Route::post('/{community}/messages/{message}/pin', [CommunityController::class, 'pinMessage'])->name('messages.pin');
    Route::post('/{community}/unpin', [CommunityController::class, 'unpinMessage'])->name('unpin');
    Route::post('/{community}/mute', [CommunityController::class, 'muteMember'])->name('mute');
    Route::post('/{community}/unmute', [CommunityController::class, 'unmuteMember'])->name('unmute');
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

Route::prefix('staff')->name('staff.')->group(function () {
    Route::get('login', [StaffAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [StaffAuthController::class, 'login'])->name('login.attempt');
    Route::post('logout', [StaffAuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth:staff', EnsureStaffActive::class])->group(function () {
        // مهامي - لكل موظف بغض النظر عن دوره
        Route::get('tasks', [StaffTaskController::class, 'index'])->name('tasks.index');
        Route::post('tasks/reorder', [StaffTaskController::class, 'reorder'])->name('tasks.reorder');
        Route::get('tasks/{task}/student', [TaskStudentController::class, 'show'])->name('tasks.student.show');
        Route::get('tasks/{task}/student/documents/{document}', [TaskStudentController::class, 'download'])->name('tasks.student.documents.download');
        Route::put('tasks/{task}/student', [TaskStudentController::class, 'update'])->name('tasks.student.update');
        Route::post('tasks/{task}/student/documents', [TaskStudentController::class, 'upload'])->name('tasks.student.upload');
        Route::get('tasks/{task}', [StaffTaskController::class, 'show'])->name('tasks.show');
        Route::post('tasks/{task}/start', [StaffTaskController::class, 'startWork'])->name('tasks.start');
        Route::post('tasks/{task}/move', [StaffTaskController::class, 'move'])->name('tasks.move');
        Route::post('tasks/{task}/submit', [StaffTaskController::class, 'submit'])->name('tasks.submit');
        Route::delete('tasks/{task}/submission-file', [StaffTaskController::class, 'deleteSubmissionFile'])->name('tasks.submission-file.delete');
        Route::post('tasks/{task}/comments', [StaffTaskController::class, 'addComment'])->name('tasks.comments.store');

        Route::get('notifications/latest', [StaffNotificationController::class, 'latest'])->name('notifications.latest');
        Route::post('notifications/mark-read', [StaffNotificationController::class, 'markRead'])->name('notifications.mark-read');

        // شات الفريق الجماعي - كل الموظفين مع بعض
        Route::get('team-chat', [StaffTeamChatController::class, 'index'])->name('team-chat.index');
        Route::get('team-chat/messages', [StaffTeamChatController::class, 'messages'])->name('team-chat.messages');
        Route::post('team-chat/send', [StaffTeamChatController::class, 'send'])->name('team-chat.send');
        Route::delete('team-chat/{message}', [StaffTeamChatController::class, 'destroy'])->name('team-chat.destroy');
        Route::get('team-chat/call', [StaffTeamChatController::class, 'callStatus'])->name('team-chat.call.status');
        Route::post('team-chat/call/start', [StaffTeamChatController::class, 'callStart'])->name('team-chat.call.start');
        Route::post('team-chat/call/end', [StaffTeamChatController::class, 'callEnd'])->name('team-chat.call.end');

        // الرسائل الخاصة (1-on-1) بين أي موظفين
        Route::get('messages', [StaffDirectMessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{staffMember}', [StaffDirectMessageController::class, 'show'])->name('messages.show');
        Route::get('messages/{staffMember}/fetch', [StaffDirectMessageController::class, 'messages'])->name('messages.fetch');
        Route::post('messages/{staffMember}/send', [StaffDirectMessageController::class, 'send'])->name('messages.send');
        Route::delete('messages/message/{message}', [StaffDirectMessageController::class, 'destroy'])->name('messages.destroy');
        Route::get('messages/{staffMember}/call', [StaffDirectMessageController::class, 'callStatus'])->name('messages.call.status');
        Route::post('messages/{staffMember}/call/start', [StaffDirectMessageController::class, 'callStart'])->name('messages.call.start');
        Route::post('messages/{staffMember}/call/end', [StaffDirectMessageController::class, 'callEnd'])->name('messages.call.end');

        Route::post('profile/status', [StaffProfileController::class, 'updateStatus'])->name('profile.status');
        Route::get('profile', [StaffProfileController::class, 'edit'])->name('profile.edit');
        Route::post('profile', [StaffProfileController::class, 'update'])->name('profile.update');
        Route::post('profile/password', [StaffProfileController::class, 'updatePassword'])->name('profile.password');

        // الاجتماعات - أي موظف يشوف اجتماعاته، والجدولة/الإلغاء للمدير فقط
        Route::get('meetings', [StaffMeetingController::class, 'index'])->name('meetings.index');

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

            Route::post('meetings', [StaffMeetingController::class, 'store'])->name('meetings.store');
            Route::delete('meetings/{meeting}', [StaffMeetingController::class, 'destroy'])->name('meetings.destroy');

            Route::post('team-chat/purge-files', [StaffTeamChatController::class, 'purgeAllFiles'])->name('team-chat.purge-files');
        });

        // لوحة الأداء وبيانات الفريق - للمدير ومراقب الأداء
        Route::middleware('staff.role:manager,monitor')->group(function () {
            Route::get('performance', [StaffPerformanceController::class, 'index'])->name('performance');
            Route::get('team', [StaffTeamController::class, 'index'])->name('team.index');
            Route::put('team/{target}', [StaffTeamController::class, 'update'])->name('team.update');
        });

        // الأرشيف - الوصول محكوم من داخل الكونترولر نفسه (canAccessArchive):
        // المدير دايماً، وأي موظف عادي مُنح صلاحية can_access_archive صراحة
        Route::get('archive', [StaffArchiveController::class, 'index'])->name('archive.index');
        Route::post('archive', [StaffArchiveController::class, 'store'])->name('archive.store');
        Route::put('archive/{document}', [StaffArchiveController::class, 'update'])->name('archive.update');
        Route::delete('archive/{document}', [StaffArchiveController::class, 'destroy'])->name('archive.destroy');
        Route::post('archive/categories', [StaffArchiveController::class, 'storeCategory'])->name('archive.categories.store');
        Route::put('archive/categories/{category}', [StaffArchiveController::class, 'updateCategory'])->name('archive.categories.update');
        Route::delete('archive/categories/{category}', [StaffArchiveController::class, 'destroyCategory'])->name('archive.categories.destroy');
        Route::post('archive/categories/{category}/share', [StaffArchiveController::class, 'shareFolder'])->name('archive.categories.share');

        // الطلبات المتوفرة حالياً (تذاكر الخدمات) - الوصول محكوم من داخل
        // الكونترولر (canViewTickets/canClaimTickets)، نفس نمط الأرشيف
        Route::get('tickets', [StaffServiceTicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/{ticket}', [StaffServiceTicketController::class, 'show'])->name('tickets.show');
        Route::post('tickets/{ticket}/claim', [StaffServiceTicketController::class, 'claim'])->name('tickets.claim');
        Route::post('tickets/{ticket}/release', [StaffServiceTicketController::class, 'release'])->name('tickets.release');
        Route::post('tickets/{ticket}/submit', [StaffServiceTicketController::class, 'submit'])->name('tickets.submit');
        Route::post('tickets/{ticket}/submit/undo', [StaffServiceTicketController::class, 'undoSubmission'])->name('tickets.submit.undo');
        Route::delete('tickets/{ticket}/deliverables/{index}', [StaffServiceTicketController::class, 'deleteDeliverable'])->whereNumber('index')->name('tickets.deliverables.delete');
    });
});
