<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Scholarship;
use App\Models\StudentDocument;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class StudentDashboardController extends Controller
{
    public function student()
    {
        $student = Auth::user();

        $announcements = \App\Models\Setting::get('announcements_enabled', true)
            ? Announcement::active()->where('show_in_banner', true)->ordered()->get()
            : collect();

        $profileCompletion = $student->calculateProfileCompletion();
        
        // جلب الإحصائيات الحقيقية من قاعدة البيانات
        $favoritesCount = $student->favoriteScholarships()->count();
        
        // الطلبات النشطة (pending)
        $applicationsCount = $student->orders()->where('status', 'pending')->count();
        
        // الطلبات المكتملة (paid)
        $completedCount = $student->orders()->where('status', 'paid')->count();
        
        // قيد المراجعة (pending_review)
        $reviewCount = $student->orders()->where('status', 'pending_review')->count();
        
        $stats = [
            'favorites' => $favoritesCount,
            'applications' => $applicationsCount,
            'completed' => $completedCount,
            'review' => $reviewCount,
        ];

        // جلب المنح الموصى بها
        $recommended_scholarships = Scholarship::active()
            ->whereDoesntHave('favoritedBy', function ($query) use ($student) {
                $query->where('user_id', $student->id);
            })
            ->inRandomOrder()
            ->take(3)
            ->get();

        // جلب آخر الأنشطة من Orders
        $activities = $student->orders()
            ->with('scholarship')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($order) {
                return [
                    'type' => $order->status === 'paid' ? 'completed' : 'application',
                    'title' => $order->scholarship->title_ar ?? 'المنحة',
                    'time' => $order->created_at->diffForHumans(),
                ];
            });

        // قائمة المهام: محسوبة من بيانات حقيقية موجودة على حساب الطالب
        $uploadedDocCategories = $student->documents()->pluck('category');
        $requiredDocsComplete = collect(['passport', 'national_id', 'high_school_cert', 'birth_cert', 'cv'])
            ->every(fn ($key) => $uploadedDocCategories->contains($key));
        $hasApplication = ($applicationsCount + $completedCount) > 0;

        $tasks = [
            ['title' => 'إكمال الملف الشخصي', 'completed' => $profileCompletion >= 100, 'link' => route('dashboard.profile')],
            ['title' => 'رفع المستندات المطلوبة', 'completed' => $requiredDocsComplete, 'link' => route('dashboard.profile')],
            ['title' => 'حفظ أول منحة في المفضلة', 'completed' => $favoritesCount > 0, 'link' => route('dashboard.scholarships')],
            ['title' => 'تقديم أول طلب منحة', 'completed' => $hasApplication, 'link' => route('dashboard.scholarships')],
        ];

        // الإنجازات: محسوبة من نفس البيانات الحقيقية
        $hasLanguageCert = $uploadedDocCategories->contains('language_cert');
        $currentLevel = (int) floor(($student->xp ?? 0) / 1000) + 1;

        $badges = [
            ['icon' => '🏆', 'name' => 'البداية القوية', 'description' => 'إنشاء الحساب وتأكيد البريد الإلكتروني', 'unlocked' => true],
            ['icon' => '⭐', 'name' => 'الملف الذهبي', 'description' => 'إكمال ملفك الشخصي بنسبة 100%', 'unlocked' => $profileCompletion >= 100],
            ['icon' => '🎓', 'name' => 'المثقف الأديب', 'description' => 'رفع شهادة لغة معتمدة بالملف', 'unlocked' => $hasLanguageCert],
            ['icon' => '⚡', 'name' => 'التقديم الأول', 'description' => 'إرسال أول طلب منحة دراسية بنجاح', 'unlocked' => $hasApplication],
            ['icon' => '💎', 'name' => 'المفضلة', 'description' => 'حفظ أول منحة في قائمة المفضلة', 'unlocked' => $favoritesCount > 0],
            ['icon' => '🚀', 'name' => 'طموح لا ينتهي', 'description' => 'الوصول إلى المستوى الخامس في المنصة', 'unlocked' => $currentLevel >= 5],
        ];

        return view('dashboard.student', compact('student', 'announcements', 'stats', 'recommended_scholarships', 'activities', 'profileCompletion', 'tasks', 'badges'));
    }

    public function scholarships(Request $request)
    {
        $search = $request->get('q');
        $categories = $request->get('category'); // مصفوفة المستويات الأكاديمية القادمة من الـ Blade الجديد
        $coverages = $request->get('coverage');  // مصفوفة مزايا التمويل (JSON Array) القادمة من الـ Blade الجديد

        $query = Scholarship::active()
    ->where(function($q) {
        $q->where('deadline', '>=', now()->startOfDay())
          ->orWhereNull('deadline');
    })
            // 1. البحث النصي المشترك
            ->when($search, function ($query, $search) {
                return $query->where(function($q) use ($search) {
                    $q->where('title_ar', 'like', "%{$search}%")
                      ->orWhere('title_en', 'like', "%{$search}%")
                      ->orWhere('country', 'like', "%{$search}%")
                      ->orWhere('university', 'like', "%{$search}%")
                      ->orWhereJsonContains('tags', $search);
                });
            })
            // 2. فلتر المستوى الأكاديمي المتعدد - منحة توافق لو أي مرحلة من مراحلها تطابق أي فلتر مختار
            ->when($categories, function($q) use ($categories) {
                return $q->where(function($subQuery) use ($categories) {
                    foreach ((array)$categories as $categoryItem) {
                        $subQuery->orWhereJsonContains('categories', $categoryItem);
                    }
                });
            })
            // 3. فلتر مزايا التمويل الذكي المحدث ليتعامل مع حقول الـ JSON Array (coverage) بدقة
            ->when($coverages, function($q) use ($coverages) {
                return $q->where(function($subQuery) use ($coverages) {
                    foreach ((array)$coverages as $coverItem) {
                        $subQuery->orWhereJsonContains('coverage', $coverItem);
                    }
                });
            });

        // ترتيب المنح بالتاريخ الأحدث وتحديد عدد العناصر في الصفحة
        $scholarships = $query->latest()->paginate(12);

        // تثبيت البارامترات في روابط الترقيم السفلي لمنع اختفاء الفلاتر عند التنقل بين الصفحات
        $scholarships->appends($request->query());

        // نجيب بس النسب المخزّنة (Cache) هون عشان الصفحة تفتح بسرعة - أي منحة
        // مالهاش نسبة محدّثة بتتحلل في الخلفية عبر JS بعد التحميل (matchMissing).
        $user = Auth::user();
        [$matchScores, $matchMissing] = $this->getCachedMatchScores($user, $scholarships);

        return view('dashboard.scholarships', compact('scholarships', 'search', 'matchScores', 'matchMissing'));
    }

    /**
     * يجيب نسب التوافق المخزّنة (Cache) فقط لمجموعة منح معطاة، ويفصل اللي محتاجة
     * إعادة تحليل (matchMissing) - مشترك بين صفحة استكشاف المنح وصفحة المفضلات.
     */
    private function getCachedMatchScores($user, $scholarships): array
    {
        $cachedScores = \App\Models\ScholarshipMatchScore::where('user_id', $user->id)
            ->whereIn('scholarship_id', collect($scholarships)->pluck('id'))
            ->get()
            ->keyBy('scholarship_id');

        $matchScores = [];
        $matchMissing = [];
        foreach ($scholarships as $scholarship) {
            $cached = $cachedScores->get($scholarship->id);
            if ($cached && $cached->isFresh($user, $scholarship)) {
                $matchScores[$scholarship->id] = $cached->score;
            } else {
                $matchMissing[] = $scholarship->id;
            }
        }

        return [$matchScores, $matchMissing];
    }

    public function computeMatchScores(Request $request, \App\Services\ScholarshipMatchService $matchService)
    {
        $validated = $request->validate([
            'scholarship_ids' => 'required|array|max:20',
            'scholarship_ids.*' => 'integer',
        ]);

        $scholarships = Scholarship::active()->whereIn('id', $validated['scholarship_ids'])->get();
        $scores = $matchService->computeBatch(Auth::user(), $scholarships);

        return response()->json([
            'scores' => collect($scores)->map(fn ($s) => [
                'score' => $s->score,
                'summary' => $s->summary,
            ]),
        ]);
    }

    /**
     * دفعة "نبض" من واجهة الطالب كل بضع دقائق طالما الصفحة مفتوحة ونشطة، تُستخدم
     * لمنح 25 XP عن كل ساعة فعلية يقضيها الطالب بالموقع. الوقت المُضاف محسوب من
     * الفارق الزمني الحقيقي بين آخر نبضة والآن (ومحدود بحد أقصى) بدل الثقة بقيمة
     * ثابتة من العميل، لمنع تلاعب أي طالب بإرسال طلبات متكررة بسرعة لتضخيم النقاط.
     */
    public function xpHeartbeat(\App\Services\XpService $xpService)
    {
        $user = Auth::user();
        $now = now();

        $elapsed = $user->xp_last_heartbeat_at
            ? min((int) $now->diffInSeconds($user->xp_last_heartbeat_at, true), 400)
            : 0;

        $user->xp_active_seconds = max(0, (int) $user->xp_active_seconds + $elapsed);
        $user->total_time_spent_seconds = (int) $user->total_time_spent_seconds + $elapsed;
        $user->xp_last_heartbeat_at = $now;

        $hoursEarned = intdiv($user->xp_active_seconds, 3600);
        if ($hoursEarned > 0) {
            $user->xp_active_seconds -= $hoursEarned * 3600;
        }
        $user->save();

        if ($hoursEarned > 0) {
            $xpService->award($user, $hoursEarned * 25, 'time on site');
        }

        return response()->json(['success' => true, 'total_time_spent_seconds' => $user->total_time_spent_seconds]);
    }

    public function xp()
    {
        if (!\App\Models\Setting::get('xp_enabled', true)) {
            return redirect()->route('dashboard.student');
        }

        $user = Auth::user();

        $currentLevel = (int) floor($user->xp / 1000) + 1;
        $xpInCurrentLevel = $user->xp % 1000;
        $xpRemaining = 1000 - $xpInCurrentLevel;
        $progressPercentage = ($xpInCurrentLevel / 1000) * 100;

        $transactions = $user->xpTransactions()->with('admin:id,name')->latest()->paginate(15);

        $redemptionServices = \App\Models\XpRedemptionService::where('is_active', true)->orderBy('sort_order')->get();
        $redemptionRequests = \App\Models\XpRedemptionRequest::where('user_id', $user->id)->with(['service:id,name,icon', 'messages.sender:id,name'])->latest()->get();

        return view('dashboard.xp', compact('user', 'currentLevel', 'xpInCurrentLevel', 'xpRemaining', 'progressPercentage', 'transactions', 'redemptionServices', 'redemptionRequests'));
    }

    /**
     * الطالب يطلب استبدال نقاطه بخدمة من متجر الخدمات (تقديم مجاني/سيرة
     * ذاتية/خطاب نية/خطاب توصية). ينخصم السعر فوراً وقت الطلب (زي أي عملية
     * شراء بنقاط) لمنع الطلب المتكرر لنفس الرصيد قبل ما الإدارة تعالجه.
     */
    public function redeemXp(Request $request, \App\Services\XpService $xpService)
    {
        if (!\App\Models\Setting::get('xp_enabled', true)) {
            abort(404);
        }

        $validated = $request->validate([
            'service_id' => 'required|exists:xp_redemption_services,id',
            'notes' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();
        $service = \App\Models\XpRedemptionService::where('is_active', true)->findOrFail($validated['service_id']);

        if ($user->xp < $service->xp_cost) {
            return back()->with('error', __('رصيدك من نقاط XP غير كافٍ لطلب هذه الخدمة.'));
        }

        $redemptionRequest = \App\Models\XpRedemptionRequest::create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'xp_cost_snapshot' => $service->xp_cost,
            'status' => 'pending',
            'student_notes' => $validated['notes'] ?? null,
        ]);

        $xpService->award($user, -$service->xp_cost, 'استبدال نقاط: ' . $service->name);

        try {
            $admins = User::where('role', 'super_admin')
                ->orWhereJsonContains('permissions', 'xp-requests')
                ->get();
            foreach ($admins as $admin) {
                $admin->notify(new \App\Notifications\NewXpRedemptionRequestNotification($redemptionRequest));
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to notify admins of new XP redemption request: ' . $e->getMessage());
        }

        return back()->with('success', __('تم إرسال طلبك بنجاح! فريقنا سيتواصل معك قريباً.'));
    }

    /**
     * رسالة الطالب بمحادثة طلب استبدال نقاط معيّن - محمية بالتحقق إنه الطلب
     * فعلاً إله (منعاً إنه يكتب بمحادثة طلب طالب تاني عبر تخمين الـ id).
     */
    public function xpRedemptionShow(\App\Models\XpRedemptionRequest $redemptionRequest)
    {
        abort_unless($redemptionRequest->user_id === Auth::id(), 403);
        $redemptionRequest->load(['messages.sender:id,name']);
        return view('dashboard.xp-redemption-show', compact('redemptionRequest'));
    }

    public function xpRedemptionMessage(Request $request, \App\Models\XpRedemptionRequest $redemptionRequest)
    {
        abort_unless($redemptionRequest->user_id === Auth::id(), 403);

        if ($redemptionRequest->status === 'completed') {
            return back()->with('error', __('لا يمكن إضافة مرفقات أو رسائل إلى طلب مكتمل.'));
        }

        $validated = $request->validate([
            'message_text' => 'nullable|string|max:2000',
            'file' => 'nullable|file|max:8192',
        ]);

        if (empty($validated['message_text']) && !$request->hasFile('file')) {
            return back()->with('error', __('اكتب رسالة أو أرفق ملف على الأقل.'));
        }

        $redemptionRequest->messages()->create([
            'sender_id' => Auth::id(),
            'sender_type' => 'user',
            'message_text' => $validated['message_text'] ?? '',
            'file_path' => $request->hasFile('file') ? $request->file('file')->store('xp-redemptions/chat', 'public') : null,
        ]);

        return back()->with('success', __('تم إرسال الرسالة'));
    }

    public function show(Scholarship $scholarship)
    {
        if ($scholarship->status !== 'active') {
            abort(404);
        }

        $recommended_tags = $scholarship->recommended_tags ?? ['ممولة كاملاً', 'ماجستير', 'علوم الحاسب'];

        $hasPaid = false;
        $isFavorited = false;
        $matchScore = null;
        if (Auth::check()) {
            $hasPaid = \App\Models\Order::paid()
                ->where('user_id', Auth::id())
                ->where('scholarship_id', $scholarship->id)
                ->exists();
            $isFavorited = $scholarship->favoritedBy()->where('user_id', Auth::id())->exists();

            $matchService = app(\App\Services\ScholarshipMatchService::class);
            $scores = $matchService->getOrComputeScores(Auth::user(), collect([$scholarship]));
            $matchScore = $scores[$scholarship->id] ?? null;
        }

        return view('dashboard.show', compact('scholarship', 'matchScore', 'recommended_tags', 'hasPaid', 'isFavorited'));
    }

    public function applications()
    {
        $student = Auth::user();
        $applications = $student->orders()
            ->with('scholarship')
            ->latest()
            ->paginate(10);
            
        return view('dashboard.applications', compact('applications'));
    }

    public function favorites()
    {
        $user = Auth::user();
        $scholarships = $user->favoriteScholarships()->get();

        [$matchScores, $matchMissing] = $this->getCachedMatchScores($user, $scholarships);

        return view('dashboard.favorites', compact('scholarships', 'matchScores', 'matchMissing'));
    }

    public function profile()
    {
        $user = Auth::user();
        $profileCompletion = $user->calculateProfileCompletion();
        $documents = $user->documents()->latest()->get();
        return view('dashboard.profile', compact('user', 'profileCompletion', 'documents'));
    }

    public function storeDocument(Request $request)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:100',
            'category' => 'nullable|string|max:50',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:2048',
        ]);

        $path = $request->file('file')->store('documents', 'public');

        if (!empty($validated['category'])) {
            $existing = StudentDocument::where('user_id', Auth::id())
                ->where('category', $validated['category'])
                ->first();

            if ($existing) {
                try {
                    Storage::disk('public')->delete($existing->file_path);
                } catch (\Throwable $e) {
                }
                $existing->update([
                    'label' => $validated['label'],
                    'file_path' => $path,
                    'status' => 'pending',
                    'admin_note' => null,
                ]);

                $this->refreshProfileCompletionAndReferral();

                return redirect()->route('dashboard.profile')->with('success', __('تم تحديث المستند بنجاح'));
            }
        }

        StudentDocument::create([
            'user_id' => Auth::id(),
            'category' => $validated['category'] ?? null,
            'label' => $validated['label'],
            'file_path' => $path,
        ]);

        $this->refreshProfileCompletionAndReferral();

        return redirect()->route('dashboard.profile')->with('success', __('تم رفع المستند بنجاح'));
    }

    /**
     * يُستدعى بعد أي إجراء ممكن يرفع نسبة اكتمال الملف الشخصي (رفع مستند
     * جديد) - يحدّث النسبة المخزّنة ويتحقق إذا استحق داعي هذا الطالب نقاطه.
     */
    private function refreshProfileCompletionAndReferral(): void
    {
        $user = Auth::user();
        $user->profile_completion = $user->calculateProfileCompletion();
        $user->save();

        app(\App\Services\XpService::class)->checkReferralReward($user);
    }

    public function renameDocument(Request $request, StudentDocument $document)
    {
        abort_unless($document->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'label' => 'required|string|max:100',
        ]);

        $document->update(['label' => $validated['label']]);

        return redirect()->route('dashboard.profile')->with('success', __('تم إعادة تسمية المستند بنجاح'));
    }

    public function destroyDocument(StudentDocument $document)
    {
        abort_unless($document->user_id === Auth::id(), 403);

        try {
            Storage::disk('public')->delete($document->file_path);
        } catch (\Throwable $e) {
        }
        $document->delete();
        $this->refreshProfileCompletionAndReferral();

        return redirect()->route('dashboard.profile')->with('success', __('تم حذف المستند بنجاح'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'name' => 'required|string|max:255',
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
            'languages' => 'nullable|array',
            'languages.*.name' => 'nullable|string|max:50',
            'languages.*.level' => 'nullable|string|max:100',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ];

        $validated = $request->validate($rules);

        if ($request->hasFile('avatar')) {
            // Best-effort cleanup: some S3-compatible backends (e.g. Cloudflare R2)
            // return 403 instead of 404 for a HeadObject on a missing key, which
            // makes exists() throw rather than return false. Just attempt the
            // delete directly and ignore failures.
            if ($user->getRawOriginal('avatar')) {
                try {
                    Storage::disk('public')->delete($user->getRawOriginal('avatar'));
                } catch (\Throwable $e) {
                }
            }
            $user->avatar = \App\Services\ImageOptimizer::store($request->file('avatar'), 'avatars', 500);
        }

        // avatar is handled above from the raw uploaded file; fill()'ing the raw
        // validated request value would overwrite the stored path with the
        // UploadedFile object. Documents are managed separately via
        // storeDocument()/renameDocument()/destroyDocument().
        unset($validated['avatar']);

        if (isset($validated['languages'])) {
            $validated['languages'] = array_values(array_filter(
                $validated['languages'],
                fn ($lang) => !empty($lang['name']) || !empty($lang['level'])
            ));
        }

        $user->fill($validated);
        $user->profile_completion = $user->calculateProfileCompletion();
        $user->save();

        app(\App\Services\XpService::class)->checkReferralReward($user);

        return redirect()->route('dashboard.profile')->with('success', __('تم تحديث الملف الشخصي بنجاح'));
    }

    public function settings()
    {
        $user = Auth::user();
        return view('dashboard.settings', compact('user'));
    }

    public function updateSettings(Request $request)
    {
        $user = Auth::user();
        $formType = $request->input('form_type');

        if ($formType === 'profile') {
            $request->validate([
                'name' => 'required|string|max:255',
                'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'current_password' => 'nullable|required_with:new_password|string',
                'new_password' => 'nullable|string|min:8|confirmed',
            ]);

            if ($request->filled('new_password')) {
                if (!Hash::check($request->current_password, $user->password)) {
                    return back()->with('error', __('كلمة المرور الحالية غير صحيحة'));
                }
                $user->password = $request->new_password;
            }

            $user->name = $request->name;

            if ($request->hasFile('avatar')) {
                if ($user->getRawOriginal('avatar')) {
                    try {
                        Storage::disk('public')->delete($user->getRawOriginal('avatar'));
                    } catch (\Throwable $e) {
                    }
                }
                $user->avatar = \App\Services\ImageOptimizer::store($request->file('avatar'), 'avatars', 500);
            }

            $user->save();

            return back()->with('success', __('تم تحديث الحساب بنجاح'));
        }

        if ($formType === 'privacy') {
            $preferences = $user->preferences ?? [];
            $preferences['profile_visible_to_scholarships'] = $request->boolean('profile_visible_to_scholarships');
            $preferences['receive_university_messages'] = $request->boolean('receive_university_messages');
            $user->preferences = $preferences;
            $user->save();

            return back()->with('success', __('تم حفظ إعدادات الخصوصية بنجاح'));
        }

        if ($formType === 'notifications') {
            $preferences = $user->preferences ?? [];
            $preferences['notify_new_scholarships'] = $request->boolean('notify_new_scholarships');
            $user->preferences = $preferences;
            $user->save();

            return back()->with('success', __('تم حفظ تفضيلات الإشعارات بنجاح'));
        }

        return back();
    }

    public function notifications()
    {
        $notifications = Auth::user()->notifications()->latest()->paginate(20);
        return view('dashboard.notifications', compact('notifications'));
    }

    public function services()
    {
        return view('dashboard.services');
    }

    public function toggleFavorite(Scholarship $scholarship)
    {
        $user = Auth::user();
        
        $exists = $user->favoriteScholarships()->where('scholarship_id', $scholarship->id)->exists();
        
        if ($exists) {
            $user->favoriteScholarships()->detach($scholarship->id);
            return back()->with('success', __('تمت إزالة المنحة من المفضلة'));
        }
        
        $user->favoriteScholarships()->attach($scholarship->id);
        return back()->with('success', __('تمت إضافة المنحة إلى المفضلة'));
    }

    public function ticketShow(SupportTicket $ticket)
    {
        if ($ticket->user_id !== Auth::id()) {
            abort(403);
        }
        return view('dashboard.ticket-chat', compact('ticket'));
    }

    public function communications(Request $request)
    {
        if (!\App\Models\Setting::get('communications_enabled', true)) {
            return redirect()->route('dashboard.student');
        }

        return app(\App\Http\Controllers\CommunicationsController::class)->index($request);
    }

    public function testimonial()
    {
        $testimonial = \App\Models\Testimonial::where('user_id', Auth::id())->latest()->first();
        return view('dashboard.testimonial', compact('testimonial'));
    }

    public function community()
    {
        abort_unless(\App\Models\Setting::get('communities_enabled', true), 404);

        return view('dashboard.community');
    }

    public function documentRequests()
    {
        $serviceEnabled = \App\Models\Setting::get('document_service_enabled', true);
        $documents = $serviceEnabled ? \App\Models\OfficialDocument::active()->ordered()->get() : collect();

        // نميّز تذاكر طلب المستندات عن باقي تذاكر الدعم الفني بادئة ثابتة بالعنوان
        $myRequests = SupportTicket::where('user_id', Auth::id())
            ->where('subject', 'like', '📄 طلب استخراج مستند:%')
            ->latest()
            ->get();

        return view('dashboard.document-requests', compact('documents', 'myRequests', 'serviceEnabled'));
    }

    public function submitDocumentRequest(Request $request)
    {
        if (!\App\Models\Setting::get('document_service_enabled', true)) {
            return redirect()->route('dashboard.document-requests')
                ->with('error', __('خدمة استخراج الأوراق متوقفة مؤقتاً حالياً.'));
        }

        $activeTitles = \App\Models\OfficialDocument::active()->pluck('title')->toArray();

        $request->validate([
            'document_type' => 'required|string|in:' . implode(',', $activeTitles),
            'notes' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();
        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'subject' => '📄 طلب استخراج مستند: ' . $request->document_type,
            'priority' => 'medium',
            'status' => 'pending',
            'ai_summary' => "طلب الطالب {$user->name} استخراج مستند رسمي: {$request->document_type}."
                . ($request->filled('notes') ? "\n\nملاحظات إضافية من الطالب:\n{$request->notes}" : ''),
        ]);

        try {
            User::admins()->get()->each->notify(new \App\Notifications\NewTicketNotification($ticket));
        } catch (\Exception $e) {
            \Log::warning('Failed to notify admins of document request: ' . $e->getMessage());
        }

        return redirect()->route('dashboard.document-requests')
            ->with('success', __('تم إرسال طلبك بنجاح! فريقنا رح يتواصل معك قريباً عبر مركز التواصل.'));
    }

    public function storeTestimonial(Request $request)
    {
        $student = Auth::user();

        if (\App\Models\Testimonial::where('user_id', $student->id)->exists()) {
            return redirect()->route('dashboard.testimonial')
                ->with('error', __('لديك تجربة مشاركة بالفعل، يمكنك تعديلها بدلاً من إضافة تجربة جديدة.'));
        }

        $validated = $request->validate([
            'content' => 'required|string|max:2000',
            'rating' => 'required|integer|min:1|max:5',
            'university_url' => 'nullable|url|max:2000',
        ]);

        \App\Models\Testimonial::create([
            'user_id' => $student->id,
            'name' => $student->name,
            'university_url' => $validated['university_url'] ?? null,
            'university' => $student->university ?: ($student->bachelor_university ?: 'طالب أوربيت'),
            'content' => $validated['content'],
            'rating' => $validated['rating'],
            'avatar' => $student->avatar,
            'is_active' => false,
            'status' => 'pending',
        ]);

        return redirect()->route('dashboard.testimonial')
            ->with('success', __('شكراً لمشاركتك! تجربتك الآن قيد المراجعة من الإدارة.'));
    }

    public function updateTestimonial(Request $request)
    {
        $testimonial = \App\Models\Testimonial::where('user_id', Auth::id())->firstOrFail();

        $validated = $request->validate([
            'content' => 'required|string|max:2000',
            'rating' => 'required|integer|min:1|max:5',
            'university_url' => 'nullable|url|max:2000',
        ]);

        // أي تعديل على المحتوى - سواء بعد الرفض أو حتى بعد الموافقة - بيرجعها
        // لقيد المراجعة، عشان الإدارة تراجع النص الجديد قبل ما يظهر بالموقع.
        $testimonial->update([
            'content' => $validated['content'],
            'rating' => $validated['rating'],
            'university_url' => $validated['university_url'] ?? null,
            'status' => 'pending',
            'is_active' => false,
            'admin_note' => null,
        ]);

        return redirect()->route('dashboard.testimonial')
            ->with('success', __('تم تحديث تجربتك وأصبحت قيد المراجعة من جديد.'));
    }
}